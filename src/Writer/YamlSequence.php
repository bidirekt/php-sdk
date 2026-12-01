<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Writer;

/**
 * A flow sequence of plain scalars, quoted only where YAML needs it, with `~` for null.
 */
final class YamlSequence
{
    /**
     * @param list<string|null> $items
     */
    public function __construct(
        public array $items,
    ) {}
}
