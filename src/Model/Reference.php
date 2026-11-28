<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model;

/**
 * A schema name a block uses, where it is written.
 */
final class Reference
{
    public function __construct(
        public string $schema,
        public SourceLocation $location,
    ) {}
}
