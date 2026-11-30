#!/bin/sh
# Runs in the php service of compose.yaml: installs the SDK from the checkout, then runs generate in a copy of every
# success fixture, which writes its contracts/generated.yaml there for the cli service to publish.
set -eu

mkdir /tmp/sdk
cp -R /checkout/bin /checkout/src /checkout/composer.json /checkout/composer.lock /tmp/sdk
composer install --no-dev --no-progress --quiet -d /tmp/sdk

failed=0
for expected in /checkout/tests/fixtures/*/expected.yaml; do
  source=$(dirname "$expected")
  fixture=/work/$(basename "$source")
  cp -R "$source" "$fixture"
  args=$(cat "$fixture/args.txt" 2>/dev/null || true)
  if ! output=$(cd "$fixture" && php /tmp/sdk/bin/php-sdk generate $args 2>&1); then
    failed=1
    echo "FAIL generate $(basename "$source")"
    printf '%s\n' "$output" | sed 's/^/  /'
  fi
done
exit "$failed"
