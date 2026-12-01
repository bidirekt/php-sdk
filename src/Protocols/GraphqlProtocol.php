<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Protocols;

use Bidirekt\PhpSdk\Model\MergedBlock;
use Bidirekt\PhpSdk\Model\NodeExtra;
use Bidirekt\PhpSdk\Model\ProtocolBlock;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\BlocksToMerged;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlBlock;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlExtra;
use Bidirekt\PhpSdk\Model\Reference;
use Bidirekt\PhpSdk\Writer\Protocols\Graphql\BlockToYaml;
use Bidirekt\PhpSdk\Writer\Protocols\Graphql\FieldExtraToYaml;
use Bidirekt\PhpSdk\Writer\YamlMap;

final class GraphqlProtocol implements Protocol
{
    public const NAME = 'graphql';

    public function name(): string
    {
        return self::NAME;
    }

    public function merge(array $sideBlocks): MergedBlock
    {
        return BlocksToMerged::sideBlocksToMerged($sideBlocks);
    }

    public function references(ProtocolBlock $block): array
    {
        if (!$block instanceof GraphqlBlock) {
            return [];
        }
        $references = [];
        foreach ($block->operations as $operation) {
            foreach ([...$operation->arguments, ...$operation->returns] as $use) {
                if ($use !== null) {
                    $references[] = new Reference($use->schema, $use->location, self::NAME);
                }
            }
        }

        return $references;
    }

    public function toYaml(ProtocolBlock $block): YamlMap
    {
        if (!$block instanceof GraphqlBlock) {
            return new YamlMap();
        }

        return BlockToYaml::blockToYaml($block);
    }

    public function extraToYaml(NodeExtra $extra, YamlMap $fields): void
    {
        if ($extra instanceof GraphqlExtra) {
            FieldExtraToYaml::extraToYaml($extra, $fields);
        }
    }

    public function missingSchemaToMessage(string $schema): ?string
    {
        $primitive = GraphqlExtra::PRIMITIVE_NAMES[$schema] ?? null;
        if ($primitive === null) {
            return null;
        }

        return sprintf('%s is GraphQL\'s name: write %s, or [\'scalar\' => \'%s\'] (scalar:%s in a tag) to declare that GraphQL type', $schema, $primitive, $schema, $schema);
    }
}
