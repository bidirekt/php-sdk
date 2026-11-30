<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model;

/**
 * A block as one handler declares it, before the blocks of its side are merged.
 */
final class SideBlock
{
    /**
     * @param string|null $provider the provider it consumes from, null on the provides side
     */
    public function __construct(
        public ?string $provider,
        public ProtocolBlock $block,
    ) {}
}
