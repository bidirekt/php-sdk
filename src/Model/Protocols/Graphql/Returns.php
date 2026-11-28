<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Model\Protocols\Graphql;

/**
 * The shape a call reads: a type as it is, a type or null, or a list of it.
 */
final class Returns
{
    /**
     * @param 'type'|'nullable'|'list' $form
     * @param bool $nullable whether the list may be null
     * @param bool $nullableItems whether an item of the list may be null
     * @param string|null $name the name of the schema it becomes, null for the one it is named after
     */
    public function __construct(
        public string $form,
        public ReturnedType $type,
        public bool $nullable = false,
        public bool $nullableItems = false,
        public ?string $name = null,
    ) {}
}
