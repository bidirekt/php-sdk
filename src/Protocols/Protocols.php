<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Protocols;

final class Protocols
{
    /**
     * @return list<Protocol>
     */
    public static function all(): array
    {
        return [new RestProtocol(), new GraphqlProtocol()];
    }
}
