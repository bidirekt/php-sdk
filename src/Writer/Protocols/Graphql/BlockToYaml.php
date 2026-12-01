<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Writer\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlBlock;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\Operation;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\SchemaUse;
use Bidirekt\PhpSdk\Writer\YamlMap;
use Bidirekt\PhpSdk\Writer\YamlSequence;

final class BlockToYaml
{
    private const OPERATION_KINDS = ['query', 'mutation'];

    public static function blockToYaml(GraphqlBlock $block): YamlMap
    {
        $graphql = new YamlMap();
        if ($block->graph !== null) {
            $graphql->add('graph', $block->graph->name);
        }
        foreach (self::OPERATION_KINDS as $kind) {
            $operations = array_values(array_filter($block->operations, static fn(Operation $operation): bool => $operation->kind === $kind));
            if ($operations === []) {
                continue;
            }
            usort($operations, static fn(Operation $a, Operation $b): int => strcmp($a->name, $b->name));
            $fields = new YamlMap();
            foreach ($operations as $operation) {
                $fields->add($operation->name, self::operationToYaml($operation));
            }
            $graphql->add($kind, $fields);
        }

        return $graphql;
    }

    private static function operationToYaml(Operation $operation): YamlMap
    {
        $field = new YamlMap();
        if ($operation->arguments !== [null]) {
            $field->add('arguments', self::usesToYaml($operation->arguments));
        }
        $field->add('returns', self::usesToYaml($operation->returns));

        return $field;
    }

    /**
     * One schema as its name, several as a list of names, with `~` for a handler that sends no arguments.
     *
     * @param list<SchemaUse|null> $uses
     */
    private static function usesToYaml(array $uses): string|YamlSequence
    {
        $names = array_map(static fn(?SchemaUse $use): ?string => $use?->schema, $uses);
        if (count($names) === 1 && $names[0] !== null) {
            return $names[0];
        }

        return new YamlSequence($names);
    }
}
