<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD | Attribute::TARGET_FUNCTION | Attribute::IS_REPEATABLE)]
final class BidirektGraphqlConsumer
{
    /**
     * @param string|null $query the field of the query root it calls, or $mutation the one of the mutation root
     * @param string|null $arguments the schema of the arguments it sends
     * @param string|array<int|string, mixed>|null $returns the shape it reads
     */
    public function __construct(
        public string $provider,
        public ?string $query = null,
        public ?string $mutation = null,
        public ?string $arguments = null,
        public string|array|null $returns = null,
    ) {}
}
