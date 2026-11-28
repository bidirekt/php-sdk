<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader;

use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\SourceLocation;

/**
 * One `@bidirekt <keyword> <arguments…>` line of a docblock.
 */
final class CommentTag
{
    public const KEYWORDS = ['rest', 'request', 'response', 'graphql', 'arguments', 'returns', 'graph', 'schema', 'field'];

    /** keyword => the protocol that owns it; a protocol's own name is its handler tag, as `@bidirekt rest provides` */
    public const PROTOCOLS = [
        'rest' => 'rest',
        'request' => 'rest',
        'response' => 'rest',
        'graphql' => 'graphql',
        'arguments' => 'graphql',
        'returns' => 'graphql',
        'graph' => 'graphql',
    ];

    /** The protocols with a field tag of their own, as `@bidirekt graphql field` */
    public const VOCABULARIES = ['graphql'];

    /** The keywords that were renamed: former keyword => what to write instead */
    public const RENAMED = ['provides' => 'rest provides', 'consumes' => 'rest consumes'];

    /**
     * @param string $keyword one of KEYWORDS
     * @param list<string> $arguments
     * @param Diagnostic|null $error why the tag cannot be read whatever its keyword, as quotes outside description="…"
     * @param string|null $protocol the protocol that owns the keyword, null for `schema` and `field`
     * @param string|null $vocabulary the protocol of a `field` tag written as `@bidirekt graphql field`
     */
    public function __construct(
        public string $keyword,
        public array $arguments,
        public SourceLocation $location,
        public ?Diagnostic $error = null,
        public ?string $protocol = null,
        public ?string $vocabulary = null,
    ) {}

    /**
     * Whether the tag declares a handler: `@bidirekt rest provides …` or `@bidirekt rest consumes …`.
     */
    public function isHandler(): bool
    {
        return $this->protocol !== null && $this->keyword === $this->protocol;
    }

    /**
     * How messages show the tag: `@bidirekt rest provides GET /pets`.
     */
    public function tagToText(): string
    {
        return implode(' ', ['@bidirekt', $this->keywordToText(), ...$this->arguments]);
    }

    /**
     * How messages show the keyword: `field`, or `graphql field` for a protocol's field tag.
     */
    public function keywordToText(): string
    {
        if ($this->vocabulary === null) {
            return $this->keyword;
        }

        return $this->vocabulary . ' ' . $this->keyword;
    }

    /**
     * How messages show the tag without its arguments: `"@bidirekt graphql field"`.
     */
    public function keywordToTag(): string
    {
        return '@bidirekt ' . $this->keywordToText();
    }
}
