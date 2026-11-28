<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model;

final class Property
{
    /**
     * @param string|null $protocol the protocol whose field annotation declares it, null for the core's
     */
    public function __construct(
        public string $name,
        public SchemaNode $node,
        public SourceLocation $location,
        public ?string $protocol = null,
    ) {}
}
