<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\EnumNode;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\Graph;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlBlock;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\ReturnedType;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\Returns;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\SchemaUse;
use Bidirekt\PhpSdk\Model\SideBlock;
use Bidirekt\PhpSdk\Model\SourceLocation;
use Bidirekt\PhpSdk\Reader\CommentTag;
use Bidirekt\PhpSdk\Reader\ProtocolRead;
use Bidirekt\PhpSdk\Reader\TagArgumentsToOptions;
use Bidirekt\PhpSdk\Reader\TaggedComment;

/**
 * Reads the `@bidirekt graphql consumes` docblocks into the calls a service makes, a docblock declaring one call
 * with its `arguments` and `returns` tags, and `@bidirekt graph` into the graph it is a subgraph of. Tags name
 * schemas by their name in the contract.
 */
final class TagsToBlocks
{
    private const CONSUMES_USAGE = '@bidirekt graphql consumes <provider> query|mutation <name>';

    private const OPERATION_KINDS = ['query', 'mutation'];

    private const RETURNS_PATTERN = '/^(union=\{[^{}]*\}|[^\s?[\]]+)(\?)?(?:(\[\])(\?)?)?(?: as ([^\s?[\]]+))?$/';

    private const RETURNS_USAGE = '"<type>", "<type>?", "<type>[]", "<type>[]?", "<type>?[]" or "<type>?[]?", each with an optional "as <name>", where <type> is a schema, a primitive, scalar:<name>, enum:<A>|<B> or union={<key>: <schema>, ...}';

    private ProtocolRead $read;

    private function __construct()
    {
        $this->read = new ProtocolRead();
    }

    /**
     * @param list<TaggedComment> $comments each docblock with only its GraphQL tags
     */
    public static function commentsToBlocks(array $comments): ProtocolRead
    {
        $reader = new self();
        foreach ($comments as $comment) {
            $reader->commentToBlocks($comment);
        }

        return $reader->read;
    }

    private function commentToBlocks(TaggedComment $comment): void
    {
        foreach ($comment->tagsWith('graph') as $tag) {
            $this->graphTagToRead($tag);
        }
        $handler = $comment->handlers()[0] ?? null;
        $uses = $comment->tagsWith('arguments', 'returns');
        if ($handler === null) {
            foreach ($uses as $tag) {
                $this->read->errors[] = new Diagnostic(
                    sprintf('"@bidirekt %s" needs a "@bidirekt graphql consumes" tag in the same comment', $tag->keyword),
                    $tag->location,
                );
            }

            return;
        }
        $this->tagsToOperation($handler, $uses);
    }

    private function graphTagToRead(CommentTag $tag): void
    {
        if ($tag->error !== null) {
            $this->read->errors[] = $tag->error;

            return;
        }
        if (count($tag->arguments) !== 1) {
            $this->read->errors[] = new Diagnostic(sprintf('cannot read "%s": write "@bidirekt graph <name>"', $tag->tagToText()), $tag->location);

            return;
        }
        $this->read->blocks[] = new SideBlock(null, new GraphqlBlock([], new Graph($tag->arguments[0], $tag->location)));
    }

    /**
     * @param list<CommentTag> $uses the `arguments` and `returns` tags of the comment
     */
    private function tagsToOperation(CommentTag $handler, array $uses): void
    {
        $errors = [];
        $consumed = self::handlerToConsumed($handler);
        if ($consumed instanceof Diagnostic) {
            $errors[] = $consumed;
        }
        $arguments = null;
        $returnsTag = null;
        $seen = [];
        foreach ($uses as $tag) {
            if ($tag->error !== null) {
                $errors[] = $tag->error;

                continue;
            }
            if (isset($seen[$tag->keyword])) {
                $errors[] = new Diagnostic(sprintf('"@bidirekt %s" is declared more than once in this comment: keep one', $tag->keyword), $tag->location);

                continue;
            }
            $seen[$tag->keyword] = true;
            if ($tag->keyword === 'returns') {
                $returnsTag = $tag;

                continue;
            }
            $use = self::tagToArguments($tag);
            if ($use instanceof Diagnostic) {
                $errors[] = $use;

                continue;
            }
            $arguments = $use;
        }
        $returns = new Diagnostic(sprintf('"%s" needs a "@bidirekt returns <type>" tag in the same comment', $handler->tagToText()), $handler->location);
        if ($returnsTag !== null) {
            $returns = self::tagToReturns($returnsTag);
        }
        if ($returns instanceof Diagnostic) {
            $errors[] = $returns;
        }
        array_push($this->read->errors, ...$errors);
        if ($errors !== [] || !is_array($consumed) || !$returns instanceof Returns) {
            return;
        }
        [$provider, $kind, $name] = $consumed;
        (new ConsumedOperation($provider, $kind, $name, $arguments, $returns, $returnsTag->location, $handler->location))->addToRead($this->read);
    }

    /**
     * @return array{string, 'query'|'mutation', string}|Diagnostic the provider, the root and the field
     */
    private static function handlerToConsumed(CommentTag $handler): array|Diagnostic
    {
        if ($handler->error !== null) {
            return $handler->error;
        }
        $arguments = $handler->arguments;
        if (count($arguments) !== 4 || $arguments[0] !== 'consumes' || !in_array($arguments[2], self::OPERATION_KINDS, true)) {
            return new Diagnostic(sprintf('cannot read "%s": write "%s"', $handler->tagToText(), self::CONSUMES_USAGE), $handler->location);
        }
        $kind = $arguments[2] === 'query' ? 'query' : 'mutation';

        return [$arguments[1], $kind, $arguments[3]];
    }

    private static function tagToArguments(CommentTag $tag): SchemaUse|Diagnostic
    {
        if (count($tag->arguments) !== 1 || !self::isSchemaName($tag->arguments[0])) {
            return new Diagnostic(sprintf('cannot read "%s": write "@bidirekt arguments <schema>"', $tag->tagToText()), $tag->location);
        }

        return new SchemaUse($tag->arguments[0], $tag->location);
    }

    private static function tagToReturns(CommentTag $tag): Returns|Diagnostic
    {
        $text = implode(' ', $tag->arguments);
        if ($text === '') {
            return new Diagnostic(sprintf('cannot read "%s": write "@bidirekt returns <type>"', $tag->tagToText()), $tag->location);
        }
        if (preg_match(self::RETURNS_PATTERN, $text, $match) !== 1) {
            return self::unreadableReturns($text, $tag->location);
        }
        $written = $match[1];
        $typeNullable = ($match[2] ?? '') === '?';
        $isList = ($match[3] ?? '') === '[]';
        $name = $match[5] ?? null;
        $type = self::textToReturnedType($written, $name, $text, $tag->location);
        if ($type instanceof Diagnostic) {
            return $type;
        }
        $namesType = $type->kind === 'schema' && $type->declared !== null;
        if ($type->kind === 'schema' && !$namesType && $name !== null && !$isList && !$typeNullable) {
            return new Diagnostic(
                sprintf('cannot read "%s" as returns: a schema is returned by its own name, write "%s"', $text, $written),
                $tag->location,
            );
        }
        $ownName = $namesType ? null : $name;
        if ($isList) {
            return new Returns('list', $type, ($match[4] ?? '') === '?', $typeNullable, $ownName);
        }
        if ($typeNullable) {
            return new Returns('nullable', $type, name: $ownName);
        }

        return new Returns('type', $type, name: $ownName);
    }

    private static function textToReturnedType(string $written, ?string $name, string $text, SourceLocation $location): ReturnedType|Diagnostic
    {
        $primitive = ReturnedType::primitiveFromText($written);
        if ($primitive !== null) {
            return $primitive;
        }
        if (str_starts_with($written, 'scalar:')) {
            $scalar = substr($written, strlen('scalar:'));
            if (!self::isSchemaName($scalar)) {
                return self::unreadableReturns($text, $location);
            }

            return ReturnedType::scalar($scalar);
        }
        if (str_starts_with($written, 'enum:')) {
            $members = explode('|', substr($written, strlen('enum:')));
            if (in_array('', $members, true)) {
                return self::unreadableReturns($text, $location);
            }
            if ($name === null) {
                return new Diagnostic(sprintf('cannot read "%s" as returns: an enum needs a name, write "%s as <name>"', $text, $text), $location);
            }

            return ReturnedType::schema($name, new EnumNode($members));
        }
        if (str_starts_with($written, 'union=')) {
            $union = TagArgumentsToOptions::valueToUnion(substr($written, strlen('union=')));
            if ($union === null) {
                return self::unreadableReturns($text, $location);
            }
            if ($name === null) {
                return new Diagnostic(sprintf('cannot read "%s" as returns: a union needs a name, write "%s as <name>"', $text, $text), $location);
            }

            return ReturnedType::schema($name, $union);
        }
        if (!self::isSchemaName($written)) {
            return self::unreadableReturns($text, $location);
        }

        return ReturnedType::schema($written);
    }

    private static function isSchemaName(string $text): bool
    {
        return preg_match(TagArgumentsToOptions::SCHEMA_NAME_PATTERN, $text) === 1;
    }

    private static function unreadableReturns(string $text, SourceLocation $location): Diagnostic
    {
        return new Diagnostic(sprintf('cannot read "%s" as returns: write %s', $text, self::RETURNS_USAGE), $location);
    }
}
