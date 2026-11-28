<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model;

/**
 * A merged contract, each side's blocks keyed by the name of their protocol.
 */
final class Contract
{
    /**
     * @param array<string, ProtocolBlock> $provides protocol => block
     * @param array<string, array<string, ProtocolBlock>> $consumes provider => protocol => block
     * @param list<NamedSchema> $schemas
     */
    public function __construct(
        public array $provides = [],
        public array $consumes = [],
        public array $schemas = [],
    ) {}
}
