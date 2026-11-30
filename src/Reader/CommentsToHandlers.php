<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader;

use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\NamedSchema;
use Bidirekt\PhpSdk\Model\ObjectNode;
use Bidirekt\PhpSdk\Model\Property;
use PhpParser\Node;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt;

/**
 * Hands each protocol the tags it owns, a docblock declaring at most one handler, and reads the schemas a
 * handler's docblock declares with its `schema` and `field` tags.
 */
final class CommentsToHandlers
{
    private const BLOCK_FIELD_KEYS = ['type', 'items', 'values', 'optional', 'nullable', 'description', 'union'];

    private HandlerComments $read;

    /** @var array<int, true> node ids of the elements a docblock already declared a handler on */
    private array $handled = [];

    private function __construct()
    {
        $this->read = new HandlerComments();
    }

    /**
     * @param list<TaggedComment> $comments the docblocks of one file
     */
    public static function commentsToHandlers(array $comments): HandlerComments
    {
        $reader = new self();
        foreach ($comments as $comment) {
            $reader->commentToHandler($comment);
        }

        return $reader->read;
    }

    private function commentToHandler(TaggedComment $comment): void
    {
        $handlers = $comment->handlers();
        $protocolTags = array_values(array_filter(
            $comment->tags,
            static fn(CommentTag $tag): bool => $tag->protocol !== null && !$tag->isHandler(),
        ));
        if ($handlers === []) {
            $this->addProtocolComments($comment, $protocolTags);

            return;
        }
        $handler = array_shift($handlers);
        $id = spl_object_id($comment->element);
        if (isset($this->handled[$id])) {
            $this->read->errors[] = new Diagnostic(
                'a handler is declared more than once on this element: keep one "@bidirekt rest provides", "@bidirekt rest consumes" or "@bidirekt graphql consumes" comment',
                $handler->location,
            );

            return;
        }
        $this->handled[$id] = true;
        foreach ($handlers as $extra) {
            $this->read->errors[] = new Diagnostic(sprintf('a comment declares one handler: move "%s" to its own comment', $extra->tagToText()), $extra->location);
        }
        $attributes = self::elementToHandlerAttributes($comment->element, $comment->file);
        if ($attributes !== []) {
            foreach ($attributes as $attribute) {
                $message = sprintf('#[%s] and "%s" are both on this handler: keep one', $attribute->name, $handler->tagToText());
                $this->read->errors[] = new Diagnostic($message, $attribute->location);
                $this->read->errors[] = new Diagnostic($message, $handler->location);
            }

            return;
        }
        $this->addProtocolComments($comment, [$handler, ...$protocolTags]);
        array_push($this->read->schemas, ...$this->tagsToBlockSchemas($comment->tags));
    }

    /**
     * @param list<CommentTag> $tags
     */
    private function addProtocolComments(TaggedComment $comment, array $tags): void
    {
        $byProtocol = [];
        foreach ($tags as $tag) {
            if ($tag->protocol !== null) {
                $byProtocol[$tag->protocol][] = $tag;
            }
        }
        foreach ($byProtocol as $protocol => $own) {
            $this->read->comments[$protocol][] = new TaggedComment($comment->element, $own, $comment->file);
        }
    }

    /**
     * The schemas a handler's docblock declares: `@bidirekt schema <name>` opens one, and each
     * `@bidirekt field <name> type=…` below it, up to the next `schema`, is one of its fields.
     *
     * @param list<CommentTag> $tags
     * @return list<NamedSchema>
     */
    private function tagsToBlockSchemas(array $tags): array
    {
        $schemas = [];
        $open = null;
        foreach ($tags as $tag) {
            if ($tag->keyword === 'schema') {
                $open = new BlockSchema($tag->location);
                $name = self::tagToBlockSchemaName($tag);
                if ($name instanceof Diagnostic) {
                    $this->read->errors[] = $name;

                    continue;
                }
                $open->name = $name;
                $schemas[] = $open;

                continue;
            }
            if ($tag->keyword !== 'field') {
                continue;
            }
            if ($open === null) {
                $this->read->errors[] = new Diagnostic('"@bidirekt field" in a handler\'s comment needs a "@bidirekt schema <name>" above it', $tag->location);

                continue;
            }
            $property = self::tagToBlockProperty($tag);
            if ($property instanceof Diagnostic) {
                $this->read->errors[] = $property;
                $open->hasUnreadField = true;

                continue;
            }
            $open->properties[] = $property;
        }
        $named = [];
        foreach ($schemas as $schema) {
            if ($schema->properties === [] && !$schema->hasUnreadField) {
                $this->read->errors[] = new Diagnostic(
                    sprintf('schema "%s" has no field: annotate at least one field with "@bidirekt field"', $schema->name),
                    $schema->location,
                );
            }
            $named[] = new NamedSchema($schema->name, new ObjectNode($schema->properties), $schema->location);
        }

        return $named;
    }

    private static function tagToBlockSchemaName(CommentTag $tag): string|Diagnostic
    {
        if ($tag->error !== null) {
            return $tag->error;
        }
        if (count($tag->arguments) !== 1 || str_contains($tag->arguments[0], '=')) {
            return new Diagnostic(sprintf('cannot read "%s" in a handler\'s comment: write "@bidirekt schema <name>"', $tag->tagToText()), $tag->location);
        }

        return $tag->arguments[0];
    }

    private static function tagToBlockProperty(CommentTag $tag): Property|Diagnostic
    {
        if ($tag->error !== null) {
            return $tag->error;
        }
        $arguments = $tag->arguments;
        $name = array_shift($arguments);
        if ($name === null || str_contains($name, '=')) {
            return new Diagnostic(
                sprintf('cannot read "%s" in a handler\'s comment: write "@bidirekt field <name> type=<type>"', $tag->tagToText()),
                $tag->location,
            );
        }
        $options = TagArgumentsToOptions::argumentsToOptions($tag, $arguments, self::BLOCK_FIELD_KEYS);
        if ($options instanceof Diagnostic) {
            return $options;
        }
        $node = $options->leaf();
        if ($options->declared !== null) {
            $node = FieldToSchemaNode::withLeaf($options->declared, $node);
        }
        if ($node === null) {
            return new Diagnostic(sprintf('field "%s" in a handler\'s comment needs its type: declare it with "type=<type>"', $name), $tag->location);
        }

        return $options->nodeToProperty($name, $node, $tag->location);
    }

    /**
     * The handler attributes on the element, or on the closures and arrow functions of the statement a
     * docblock is above, as the one passed to `$app->get(...)`: both declare the handler the tags declare.
     *
     * @return list<SdkAttribute>
     */
    private static function elementToHandlerAttributes(Node $element, ParsedFile $file): array
    {
        $found = [];
        foreach (self::elementToFunctions($element) as $function) {
            foreach (SdkAttributes::elementToSdkAttributes($function, $file) as $attribute) {
                if (in_array($attribute->class, SdkAttributes::HANDLER_CLASSES, true)) {
                    $found[] = $attribute;
                }
            }
        }

        return $found;
    }

    /**
     * @return list<Node> the element when it is a function, else the outermost functions written in its statement
     */
    private static function elementToFunctions(Node $element): array
    {
        if ($element instanceof FunctionLike) {
            return [$element];
        }
        if (!$element instanceof Stmt\Expression && !$element instanceof Stmt\Return_) {
            return [];
        }

        return self::expressionToFunctions($element);
    }

    /**
     * @return list<Node>
     */
    private static function expressionToFunctions(Node $node): array
    {
        $functions = [];
        foreach ($node->getSubNodeNames() as $name) {
            $children = $node->{$name};
            if (!is_array($children)) {
                $children = [$children];
            }
            foreach ($children as $child) {
                if ($child instanceof FunctionLike) {
                    $functions[] = $child;

                    continue;
                }
                if ($child instanceof Node && !$child instanceof Stmt\ClassLike) {
                    array_push($functions, ...self::expressionToFunctions($child));
                }
            }
        }

        return $functions;
    }
}
