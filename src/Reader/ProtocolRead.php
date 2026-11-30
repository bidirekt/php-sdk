<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader;

use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\NamedSchema;
use Bidirekt\PhpSdk\Model\SideBlock;

/**
 * What a protocol's reader reads: its handlers' blocks and the schemas they derive, as a list a body declares.
 */
final class ProtocolRead
{
    /**
     * @param list<SideBlock> $blocks
     * @param list<NamedSchema> $derived
     * @param list<Diagnostic> $errors
     */
    public function __construct(
        public array $blocks = [],
        public array $derived = [],
        public array $errors = [],
    ) {}

    public function addRead(self $read): void
    {
        array_push($this->blocks, ...$read->blocks);
        array_push($this->derived, ...$read->derived);
        array_push($this->errors, ...$read->errors);
    }
}
