<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model;

/**
 * What the reader reads, duplicates included: the model rules merge them into a contract.
 */
final class Declarations
{
    /**
     * @param array<string, list<SideBlock>> $blocks protocol => the blocks of its handlers
     * @param list<NamedSchema> $schemas
     */
    public function __construct(
        public array $blocks = [],
        public array $schemas = [],
    ) {}

    /**
     * @param list<SideBlock> $blocks
     */
    public function addBlocks(string $protocol, array $blocks): void
    {
        if ($blocks === []) {
            return;
        }
        $this->blocks[$protocol] = [...$this->blocks[$protocol] ?? [], ...$blocks];
    }
}
