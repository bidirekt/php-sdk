<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model;

final class MergedBlock
{
    /**
     * @param list<Diagnostic> $errors
     */
    public function __construct(
        public ProtocolBlock $block,
        public array $errors,
    ) {}
}
