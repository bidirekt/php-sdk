<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model\Protocols\Rest;

use Bidirekt\PhpSdk\Model\SourceLocation;

final class Body
{
    public function __construct(
        public ?string $schema,
        public SourceLocation $location,
    ) {}
}
