<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Writer\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlBlock;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\Operation;
use Bidirekt\PhpSdk\Writer\YamlMap;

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
        if ($operation->arguments !== null) {
            $field->add('arguments', $operation->arguments->schema);
        }
        $field->add('returns', $operation->returns->schema);

        return $field;
    }
}
