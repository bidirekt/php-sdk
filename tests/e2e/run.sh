#!/bin/sh
# Runs generate in every success fixture, then publishes its contracts/ folder, with the *.graphqls beside it, to a throwaway broker, one participant per fixture.
# Proves the broker accepts what generate writes, then checks GraphQL consumers against a subgraph's SDL, with and without a break.
# COMPOSE_PROJECT_NAME picks the compose project (default php-sdk-e2e).
set -eu

dir=$(cd "$(dirname "$0")" && pwd)
fixtures=$(cd "$dir/../fixtures" && pwd)
project=${COMPOSE_PROJECT_NAME:-php-sdk-e2e}

compose() {
  docker compose -p "$project" -f "$dir/compose.yaml" "$@"
}

cli() {
  compose run --rm -T cli "$@" 2>&1 </dev/null
}

failed=0
cleanup() {
  if [ "$failed" != 0 ]; then
    compose logs broker
  fi
  # Without every profile, down keeps the volumes that only the services of a profile use.
  compose --profile '*' down -v --remove-orphans
}
trap 'failed=$?; cleanup' EXIT
# dash and busybox ash skip the EXIT trap when a signal kills the shell.
trap 'exit 1' HUP INT TERM

compose up -d --wait

# docker compose run reads all of a stdin that is not a terminal, such as a script piped to sh.
BIDIREKT_API_KEY=$(compose run --rm -T setup </dev/null)
export BIDIREKT_API_KEY

if ! output=$(compose run --rm -T php 2>&1 </dev/null); then
  printf '%s\n' "$output"
  exit 1
fi

# Publishes the fixture $1 from its folder as the participant $2 at the version $3: its contracts/ folder alone,
# as the command with no argument reads it, or with the fixture's SDL beside it.
publish() {
  schemas=$(cd "$fixtures/$1" && find . -maxdepth 1 -name '*.graphqls' | sort)
  compose run --rm -T -w "/work/$1" cli publish ${schemas:+contracts/ $schemas} --participant "$2" --version "$3" 2>&1 </dev/null
}

# Checks the participant $1 cannot be deployed to the environment $2 and the report carries the break $5,
# naming the fixture $3 and the provider fixture $4 it is checked against.
expect_break() {
  if output=$(cli can-i-deploy "$1" --version 1 --environment "$2"); then
    echo "FAIL $3 can be deployed against $4"
    printf '%s\n' "$output" | sed 's/^/  /'
    exit 1
  fi
  case $output in
    *"$5"*)
      echo "ok $3 cannot be deployed against $4"
      ;;
    *)
      echo "FAIL $3 against $4: expected the break"
      printf '%s\n' "$5" | sed 's/^/  /'
      echo "got"
      printf '%s\n' "$output" | sed 's/^/  /'
      exit 1
      ;;
  esac
}

published=0
rejected=0
for expected in "$fixtures"/*/expected.yaml; do
  fixture=$(basename "$(dirname "$expected")")
  participant=e2e_$(printf '%s' "$fixture" | tr - _)

  if output=$(cli create-participant "$participant") &&
    output=$(publish "$fixture" "$participant" 1); then
    published=$((published + 1))
    echo "ok $fixture"
  else
    rejected=$((rejected + 1))
    echo "FAIL $fixture"
    printf '%s\n' "$output" | sed 's/^/  /'
  fi
done

echo "$published published, $rejected rejected"
[ "$rejected" = 0 ]

provider=graphql-graph-only
if ! output=$(cli create-environment production) ||
  ! output=$(cli create-participant petstore_api) ||
  ! output=$(publish "$provider" petstore_api 1) ||
  ! output=$(cli record-deployment petstore_api --version 1 --environment production); then
  echo "FAIL deploy $provider as petstore_api"
  printf '%s\n' "$output" | sed 's/^/  /'
  exit 1
fi

compatible=graphql-consumer-reads-nullable-name
compatible_participant=e2e_$(printf '%s' "$compatible" | tr - _)
if ! output=$(cli can-i-deploy "$compatible_participant" --version 1 --environment production); then
  echo "FAIL $compatible cannot be deployed against $provider"
  printf '%s\n' "$output" | sed 's/^/  /'
  exit 1
fi
echo "ok $compatible can be deployed against $provider"

consumer=graphql-consumer-handlers-with-enum
consumer_participant=e2e_$(printf '%s' "$consumer" | tr - _)
expected_break="$consumer_participant 1 cannot be deployed to production

petstore_api (1, deployed):
  Pet.name — $consumer_participant doesn't accept null, but petstore_api may provide null (3 places)
    → $consumer_participant: handle null in the code, then mark it nullable
    → petstore_api: stop providing null there
      · mutation adoptPet returns at \"\$.name\"
      · query pet returns at \"\$.name\"
      · query pets returns at \"\$[].name\""
expect_break "$consumer_participant" production "$consumer" "$provider" "$expected_break"

enum_consumer=graphql-returns-enum
enum_participant=e2e_$(printf '%s' "$enum_consumer" | tr - _)
expected_enum_break="$enum_participant 1 cannot be deployed to production

petstore_api (1, deployed):
  Query.status — $enum_participant reads it as Status, but petstore_api provides String
    → $enum_participant: read it as String
    → petstore_api: provide it as Status there
      · query status returns at \"\$\""
expect_break "$enum_participant" production "$enum_consumer" "$provider" "$expected_enum_break"

renamed_provider=graphql-graph-renamed-type
if ! output=$(cli create-environment staging) ||
  ! output=$(publish "$renamed_provider" petstore_api 2) ||
  ! output=$(cli record-deployment petstore_api --version 2 --environment staging); then
  echo "FAIL deploy $renamed_provider as petstore_api"
  printf '%s\n' "$output" | sed 's/^/  /'
  exit 1
fi

typename_consumer=graphql-consumer-typename
typename_participant=e2e_$(printf '%s' "$typename_consumer" | tr - _)
if ! output=$(cli can-i-deploy "$typename_participant" --version 1 --environment production); then
  echo "FAIL $typename_consumer cannot be deployed against $provider"
  printf '%s\n' "$output" | sed 's/^/  /'
  exit 1
fi
echo "ok $typename_consumer can be deployed against $provider"

expected_typename_break="$typename_participant 1 cannot be deployed to staging

petstore_api (2, deployed):
  SearchHit.__typename — $typename_participant reads \"Pet\", but petstore_api doesn't provide it
    → $typename_participant: stop reading \"Pet\"
    → petstore_api: provide \"Pet\" there
      · query search returns at \"\$[].__typename\" (petstore_api: SearchResult.__typename)"
expect_break "$typename_participant" staging "$typename_consumer" "$renamed_provider" "$expected_typename_break"
