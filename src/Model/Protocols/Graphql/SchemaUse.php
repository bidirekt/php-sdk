<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\SourceLocation;

/**
 * The schema an operation's `arguments` or `returns` names, where it is written.
 */
final class SchemaUse
{
    public function __construct(
        public string $schema,
        public SourceLocation $location,
    ) {}
}
