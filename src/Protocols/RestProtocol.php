<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Protocols;

use Bidirekt\PhpSdk\Model\MergedBlock;
use Bidirekt\PhpSdk\Model\NodeExtra;
use Bidirekt\PhpSdk\Model\ProtocolBlock;
use Bidirekt\PhpSdk\Model\Protocols\Rest\ResourcesToMerged;
use Bidirekt\PhpSdk\Model\Protocols\Rest\RestBlock;
use Bidirekt\PhpSdk\Model\Reference;
use Bidirekt\PhpSdk\Writer\Protocols\Rest\ResourcesToYaml;
use Bidirekt\PhpSdk\Writer\YamlMap;

final class RestProtocol implements Protocol
{
    public const NAME = 'rest';

    public function name(): string
    {
        return self::NAME;
    }

    public function merge(array $sideBlocks): MergedBlock
    {
        return ResourcesToMerged::sideBlocksToMerged($sideBlocks);
    }

    public function references(ProtocolBlock $block): array
    {
        if (!$block instanceof RestBlock) {
            return [];
        }
        $references = [];
        foreach ($block->resources as $resource) {
            $bodies = [];
            if ($resource->request !== null) {
                $bodies[] = $resource->request;
            }
            foreach ($resource->responses as $response) {
                $bodies[] = $response->body;
            }
            foreach ($bodies as $body) {
                if ($body->schema !== null) {
                    $references[] = new Reference($body->schema, $body->location);
                }
            }
        }

        return $references;
    }

    public function toYaml(ProtocolBlock $block): YamlMap
    {
        if (!$block instanceof RestBlock) {
            return new YamlMap();
        }

        return ResourcesToYaml::resourcesToYaml($block->resources);
    }

    public function extraToYaml(NodeExtra $extra, YamlMap $fields): void {}

    public function missingSchemaToMessage(string $schema): ?string
    {
        return null;
    }
}
