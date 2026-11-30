<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader;

use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\NamedSchema;

/**
 * The docblocks' tags of each protocol, for its reader, and the schemas the handlers' docblocks declare.
 */
final class HandlerComments
{
    /**
     * @param array<string, list<TaggedComment>> $comments protocol => each docblock with only that protocol's tags
     * @param list<NamedSchema> $schemas
     * @param list<Diagnostic> $errors
     */
    public function __construct(
        public array $comments = [],
        public array $schemas = [],
        public array $errors = [],
    ) {}

    /**
     * @return list<TaggedComment>
     */
    public function protocolComments(string $protocol): array
    {
        return $this->comments[$protocol] ?? [];
    }
}
