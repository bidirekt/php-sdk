<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model;

/**
 * A schema name a block uses, where it is written.
 */
final class Reference
{
    /**
     * @param string|null $protocol the protocol whose names it is checked with, null for the core's
     */
    public function __construct(
        public string $schema,
        public SourceLocation $location,
        public ?string $protocol = null,
    ) {}
}
