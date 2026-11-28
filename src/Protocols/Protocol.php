<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Protocols;

use Bidirekt\PhpSdk\Model\MergedBlock;
use Bidirekt\PhpSdk\Model\NodeExtra;
use Bidirekt\PhpSdk\Model\ProtocolBlock;
use Bidirekt\PhpSdk\Model\Reference;
use Bidirekt\PhpSdk\Model\SideBlock;
use Bidirekt\PhpSdk\Writer\YamlMap;

/**
 * What the core asks of a protocol to merge, check and write its blocks.
 */
interface Protocol
{
    /**
     * The block's key in the contract, as `rest`.
     */
    public function name(): string;

    /**
     * @param non-empty-list<SideBlock> $sideBlocks the protocol's blocks of one side
     */
    public function merge(array $sideBlocks): MergedBlock;

    /**
     * @return list<Reference>
     */
    public function references(ProtocolBlock $block): array;

    public function toYaml(ProtocolBlock $block): YamlMap;

    /**
     * Writes the protocol's own keys of a schema node, when the extra is the protocol's.
     */
    public function extraToYaml(NodeExtra $extra, YamlMap $fields): void;

    /**
     * Why a schema name the protocol uses is not declared, when the protocol knows better than the core, as
     * GraphQL's `Int` for `integer`.
     */
    public function missingSchemaToMessage(string $schema): ?string;
}
