<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader\Protocols\Rest;

use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\NamedSchema;
use Bidirekt\PhpSdk\Model\Protocols\Rest\Body;
use Bidirekt\PhpSdk\Model\Protocols\Rest\Response;
use Bidirekt\PhpSdk\Model\Protocols\Rest\RestBlock;
use Bidirekt\PhpSdk\Model\Protocols\Rest\RestResource;
use Bidirekt\PhpSdk\Model\Protocols\Rest\SchemaNames;
use Bidirekt\PhpSdk\Model\SideBlock;
use Bidirekt\PhpSdk\Model\SourceLocation;
use Bidirekt\PhpSdk\Reader\CommentTag;
use Bidirekt\PhpSdk\Reader\NameContextVisitor;
use Bidirekt\PhpSdk\Reader\ProtocolRead;
use Bidirekt\PhpSdk\Reader\TagBodyClasses;
use Bidirekt\PhpSdk\Reader\TaggedComment;
use PhpParser\Node;

/**
 * Reads the `@bidirekt rest provides` and `@bidirekt rest consumes` docblocks into resources, a docblock declaring
 * one handler with its `request` and `response` tags. Bodies name schemas by their name in the contract.
 */
final class TagsToResources
{
    private const USAGES = [
        'provides' => ['@bidirekt rest provides <METHOD> <path>', 2],
        'consumes' => ['@bidirekt rest consumes <provider> <METHOD> <path>', 3],
    ];

    private const BODY_PATTERN = '/^([^\s[\]]+)(?:\[\](?: as ([^\s[\]]+))?)?$/';

    private ProtocolRead $read;

    private function __construct(
        private TagBodyClasses $bodyClasses,
    ) {
        $this->read = new ProtocolRead();
    }

    /**
     * @param list<TaggedComment> $comments each docblock with only its REST tags
     * @param TagBodyClasses $bodyClasses takes the class each body's schema name resolves to
     * @return ProtocolRead the resources and the lists their bodies declare
     */
    public static function commentsToResources(array $comments, TagBodyClasses $bodyClasses): ProtocolRead
    {
        $reader = new self($bodyClasses);
        foreach ($comments as $comment) {
            $reader->commentToResource($comment);
        }

        return $reader->read;
    }

    private function commentToResource(TaggedComment $comment): void
    {
        $handler = $comment->handlers()[0] ?? null;
        $bodies = $comment->tagsWith('request', 'response');
        if ($handler === null) {
            foreach ($bodies as $tag) {
                $this->read->errors[] = new Diagnostic(
                    sprintf('"@bidirekt %s" needs a "@bidirekt rest provides" or "@bidirekt rest consumes" tag in the same comment', $tag->keyword),
                    $tag->location,
                );
            }

            return;
        }
        foreach ($bodies as $tag) {
            $this->addBodyClass($tag, $comment->element);
        }
        $this->tagsToDeclarations($handler, $bodies);
    }

    private function addBodyClass(CommentTag $tag, Node $element): void
    {
        $arguments = $tag->arguments;
        if ($tag->keyword === 'response') {
            array_shift($arguments);
        }
        if (preg_match(self::BODY_PATTERN, implode(' ', $arguments), $match) !== 1) {
            return;
        }
        // `\` and `namespace\` alone name no class.
        if (preg_match('/^(?:namespace)?\\\\$/i', $match[1]) === 1) {
            return;
        }
        $class = NameContextVisitor::classNameToFullyQualified(NameContextVisitor::nodeToNameContext($element), $match[1]);
        $this->bodyClasses->addBody($match[1], $class, $tag->location);
    }

    /**
     * @param list<CommentTag> $bodies
     */
    private function tagsToDeclarations(CommentTag $handler, array $bodies): void
    {
        $errors = [];
        $lists = [];
        $endpoint = self::handlerToEndpoint($handler);
        if ($endpoint instanceof Diagnostic) {
            $errors[] = $endpoint;
        }
        $request = null;
        $responses = [];
        foreach ($bodies as $tag) {
            if ($tag->error !== null) {
                $errors[] = $tag->error;

                continue;
            }
            if ($tag->keyword === 'request') {
                if ($request !== null) {
                    $errors[] = new Diagnostic('"@bidirekt request" is declared more than once in this comment: keep one', $tag->location);

                    continue;
                }
                $body = self::argumentsToBody($tag->arguments, $tag->location, $lists);
                if ($body instanceof Diagnostic) {
                    $errors[] = $body;

                    continue;
                }
                $request = $body;

                continue;
            }
            $response = self::tagToResponse($tag, $responses, $lists);
            if ($response instanceof Diagnostic) {
                $errors[] = $response;

                continue;
            }
            $responses[] = $response;
        }
        array_push($this->read->errors, ...$errors);
        if ($endpoint instanceof Diagnostic || $errors !== []) {
            return;
        }
        [$provider, $method, $path] = $endpoint;
        $resource = new RestResource($method, $path, $request, $responses, $handler->location);
        $this->read->blocks[] = new SideBlock($provider, new RestBlock([$resource]));
        array_push($this->read->derived, ...$lists);
    }

    /**
     * @return array{string|null, string, string}|Diagnostic the provider (null on `provides`), the method and the path
     */
    private static function handlerToEndpoint(CommentTag $handler): array|Diagnostic
    {
        if ($handler->error !== null) {
            return $handler->error;
        }
        $endpointArguments = $handler->arguments;
        $form = array_shift($endpointArguments);
        if ($form !== 'provides' && $form !== 'consumes') {
            return new Diagnostic(
                sprintf('cannot read "%s": write "%s" or "%s"', $handler->tagToText(), self::USAGES['provides'][0], self::USAGES['consumes'][0]),
                $handler->location,
            );
        }
        [$usage, $count] = self::USAGES[$form];
        if (count($endpointArguments) !== $count) {
            return new Diagnostic(sprintf('cannot read "%s": write "%s"', $handler->tagToText(), $usage), $handler->location);
        }
        [$method, $path] = array_slice($endpointArguments, -2);
        $uppercase = HandlersToResources::methodToUppercaseError($method, $handler->location);
        if ($uppercase !== null) {
            return $uppercase;
        }
        $provider = null;
        if ($form === 'consumes') {
            $provider = $endpointArguments[0];
        }

        return [$provider, $method, $path];
    }

    /**
     * @param list<Response> $declared
     * @param list<NamedSchema> $lists
     */
    private static function tagToResponse(CommentTag $tag, array $declared, array &$lists): Response|Diagnostic
    {
        $arguments = $tag->arguments;
        $status = array_shift($arguments);
        if ($status === null) {
            return new Diagnostic(sprintf('cannot read "%s": write "@bidirekt response <status> [schema]"', $tag->tagToText()), $tag->location);
        }
        $number = HandlersToResources::statusToNumberError($status, $tag->location);
        if ($number !== null) {
            return $number;
        }
        foreach ($declared as $response) {
            if ($response->status === (int) $status) {
                return new Diagnostic(sprintf('response status "%s" is declared more than once in this comment: keep one', $status), $tag->location);
            }
        }
        $body = self::argumentsToBody($arguments, $tag->location, $lists);
        if ($body instanceof Diagnostic) {
            return $body;
        }

        return new Response((int) $status, $body);
    }

    /**
     * @param list<string> $arguments
     * @param list<NamedSchema> $lists
     */
    private static function argumentsToBody(array $arguments, SourceLocation $location, array &$lists): Body|Diagnostic
    {
        if ($arguments === []) {
            return new Body(null, $location);
        }
        $text = implode(' ', $arguments);
        if (preg_match(self::BODY_PATTERN, $text, $match) !== 1) {
            return new Diagnostic(
                sprintf('cannot read "%s" as a body: write "<schema>", "<schema>[]" or "<schema>[] as <name>"', $text),
                $location,
            );
        }
        if (!str_contains($text, '[]')) {
            return new Body($match[1], $location);
        }
        $list = SchemaNames::listToNamedSchema($match[1], $match[2] ?? null, $location);
        $lists[] = $list;

        return new Body($list->name, $location);
    }
}
