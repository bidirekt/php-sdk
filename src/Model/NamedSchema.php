<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model;

final class NamedSchema
{
    /**
     * @param bool $derived whether a handler's body or returns derives it, as a list: the same one derived twice is one
     * @param string|null $protocol the protocol whose names its references are checked with, null for the core's
     */
    public function __construct(
        public string $name,
        public SchemaNode $node,
        public SourceLocation $location,
        public bool $derived = false,
        public ?string $protocol = null,
    ) {}
}
