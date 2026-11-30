<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model\Protocols\Rest;

use Bidirekt\PhpSdk\Model\ProtocolBlock;

final class RestBlock implements ProtocolBlock
{
    /**
     * @param list<RestResource> $resources
     */
    public function __construct(
        public array $resources,
    ) {}
}
