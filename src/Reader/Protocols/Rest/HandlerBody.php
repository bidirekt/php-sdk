<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader\Protocols\Rest;

use Bidirekt\PhpSdk\Model\NamedSchema;
use Bidirekt\PhpSdk\Model\Protocols\Rest\Body;

final class HandlerBody
{
    /**
     * @param NamedSchema|null $list the list schema the body declares, as in `[Pet::class]`
     */
    public function __construct(
        public Body $body,
        public ?NamedSchema $list,
    ) {}
}
