<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader\Protocols\Rest;

use Bidirekt\PhpSdk\BidirektRestConsumer;
use Bidirekt\PhpSdk\BidirektRestProvider;
use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\NamedSchema;
use Bidirekt\PhpSdk\Model\Protocols\Rest\Body;
use Bidirekt\PhpSdk\Model\Protocols\Rest\Response;
use Bidirekt\PhpSdk\Model\Protocols\Rest\RestBlock;
use Bidirekt\PhpSdk\Model\Protocols\Rest\RestResource;
use Bidirekt\PhpSdk\Model\Protocols\Rest\SchemaNames;
use Bidirekt\PhpSdk\Model\SideBlock;
use Bidirekt\PhpSdk\Model\SourceLocation;
use Bidirekt\PhpSdk\Reader\AttributeArguments;
use Bidirekt\PhpSdk\Reader\ConstantArray;
use Bidirekt\PhpSdk\Reader\ConstantExpressionToValue;
use Bidirekt\PhpSdk\Reader\ConstantValue;
use Bidirekt\PhpSdk\Reader\FileSummary;
use Bidirekt\PhpSdk\Reader\ProtocolRead;
use Bidirekt\PhpSdk\Reader\SdkAttribute;
use Bidirekt\PhpSdk\Reader\SdkAttributes;
use Bidirekt\PhpSdk\Reader\TypeToSchemaNode;

/**
 * Reads `#[BidirektRestProvider]` and `#[BidirektRestConsumer]` on methods, functions, closures and arrow
 * functions into resources, each where it is written: a handler in a trait or a parent counts once.
 */
final class HandlersToResources
{
    public const CLASSES = [BidirektRestProvider::class, BidirektRestConsumer::class];

    public function __construct(
        private ConstantExpressionToValue $evaluator,
        private TypeToSchemaNode $types,
    ) {}

    /**
     * @param list<FileSummary> $files the project files that mention the SDK
     * @return ProtocolRead the resources and the lists their bodies declare
     */
    public function filesToResources(array $files): ProtocolRead
    {
        $read = new ProtocolRead();
        foreach ($files as $file) {
            foreach ($file->handlers as $attributes) {
                foreach ($attributes as $attribute) {
                    if (!in_array($attribute->class, self::CLASSES, true)) {
                        continue;
                    }
                    $attributeRead = $this->attributeToDeclarations($attribute);
                    if (is_array($attributeRead)) {
                        array_push($read->errors, ...$attributeRead);

                        continue;
                    }
                    $read->addRead($attributeRead);
                }
            }
        }

        return $read;
    }

    public static function methodToUppercaseError(string $method, SourceLocation $location): ?Diagnostic
    {
        if ($method === strtoupper($method)) {
            return null;
        }

        return new Diagnostic(sprintf('method "%s" must be uppercase: write "%s"', $method, strtoupper($method)), $location);
    }

    public static function statusToNumberError(string $status, SourceLocation $location): ?Diagnostic
    {
        if (preg_match('/^[0-9]+$/', $status) !== 1) {
            return new Diagnostic(sprintf('response status "%s" must be a number: write the status code, as 200', $status), $location);
        }
        if ((string) (int) $status !== $status) {
            return new Diagnostic(sprintf('response status "%s" must be written as %d', $status, (int) $status), $location);
        }

        return null;
    }

    /**
     * One resource and the lists its bodies declare, or every error of the attribute.
     *
     * @return ProtocolRead|list<Diagnostic>
     */
    private function attributeToDeclarations(SdkAttribute $attribute): ProtocolRead|array
    {
        $what = sprintf('#[%s]', $attribute->name);
        $arguments = $this->evaluator->argumentsToNamed($attribute->arguments, SdkAttributes::classToParameters($attribute->class), $what, $attribute->location);
        if (is_array($arguments)) {
            return $arguments;
        }
        $errors = [];
        $provider = null;
        if ($attribute->class === BidirektRestConsumer::class) {
            $provider = self::requiredString($arguments, 'provider', $what, $errors);
        }
        $method = self::requiredString($arguments, 'method', $what, $errors);
        if ($method !== null) {
            $uppercase = self::methodToUppercaseError($method, $arguments->values['method']->location);
            if ($uppercase !== null) {
                $errors[] = $uppercase;
            }
        }
        $path = self::requiredString($arguments, 'path', $what, $errors);
        $lists = [];
        $request = null;
        if (array_key_exists('request', $arguments->values)) {
            $request = $this->valueToBody($arguments->values['request'], $errors, $lists);
        }
        $responses = $this->argumentsToResponses($arguments, $what, $errors, $lists);
        if ($errors !== [] || $method === null || $path === null) {
            return $errors;
        }
        $resource = new RestResource($method, $path, $request, $responses, $attribute->location);

        return new ProtocolRead([new SideBlock($provider, new RestBlock([$resource]))], $lists);
    }

    /**
     * @param list<Diagnostic> $errors
     */
    private static function requiredString(AttributeArguments $arguments, string $name, string $what, array &$errors): ?string
    {
        $value = $arguments->stringArgument($name);
        if ($value instanceof Diagnostic) {
            $errors[] = $value;

            return null;
        }
        if ($value === null) {
            $errors[] = new Diagnostic(sprintf('%s must declare "%s"', $what, $name), $arguments->location);
        }

        return $value;
    }

    /**
     * @param list<Diagnostic> $errors
     * @param list<NamedSchema> $lists
     * @return list<Response>
     */
    private function argumentsToResponses(AttributeArguments $arguments, string $what, array &$errors, array &$lists): array
    {
        $argument = $arguments->values['responses'] ?? null;
        if ($argument === null) {
            $errors[] = new Diagnostic(sprintf('%s must declare "responses"', $what), $arguments->location);

            return [];
        }
        if (!$argument->value instanceof ConstantArray) {
            $errors[] = new Diagnostic('"responses" must be an array: write [200 => Pet::class]', $argument->location);

            return [];
        }
        $responses = [];
        $statuses = [];
        foreach ($argument->value->items as $item) {
            if ($item->key === null) {
                $errors[] = new Diagnostic(
                    sprintf('a response has no status: write it as <status> => %s', $item->value->valueToText()),
                    $item->value->location,
                );

                continue;
            }
            $status = self::keyToStatus($item->key);
            $number = self::statusToNumberError($status, $item->key->location);
            if ($number !== null) {
                $errors[] = $number;

                continue;
            }
            if (isset($statuses[(int) $status])) {
                $errors[] = new Diagnostic(sprintf('"%s" is declared more than once in "responses": keep one', $status), $item->key->location);

                continue;
            }
            $statuses[(int) $status] = true;
            $body = $this->valueToBody($item->value, $errors, $lists);
            if ($body !== null) {
                $responses[] = new Response((int) $status, $body);
            }
        }

        return $responses;
    }

    private static function keyToStatus(ConstantValue $key): string
    {
        if (is_int($key->value)) {
            return $key->intLiteral ?? (string) $key->value;
        }
        if (is_string($key->value)) {
            return $key->value;
        }

        return $key->valueToText();
    }

    /**
     * @param list<Diagnostic> $errors
     * @param list<NamedSchema> $lists
     */
    private function valueToBody(ConstantValue $value, array &$errors, array &$lists): ?Body
    {
        $body = $this->valueToHandlerBody($value);
        if (is_array($body)) {
            array_push($errors, ...$body);

            return null;
        }
        if ($body->list !== null) {
            $lists[] = $body->list;
        }

        return $body->body;
    }

    /**
     * @return HandlerBody|list<Diagnostic>
     */
    private function valueToHandlerBody(ConstantValue $value): HandlerBody|array
    {
        if ($value->value === null) {
            return new HandlerBody(new Body(null, $value->location), null);
        }
        if ($value->value instanceof ConstantArray) {
            return $this->listToHandlerBody($value, $value->value);
        }
        $schema = $this->types->valueToRefNode($value);
        if ($schema === null) {
            return [self::unreadableBody($value)];
        }
        if (is_array($schema)) {
            return $schema;
        }

        return new HandlerBody(new Body($schema->schema, $value->location), null);
    }

    /**
     * @return HandlerBody|list<Diagnostic>
     */
    private function listToHandlerBody(ConstantValue $value, ConstantArray $array): HandlerBody|array
    {
        $options = self::arrayToListOptions($array);
        if ($options === null) {
            return [self::unreadableBody($value)];
        }
        $items = $this->types->valueToRefNode($options['list']);
        if ($items === null) {
            return [new Diagnostic(
                sprintf('cannot read %s as the items of a list: write a class with #[BidirektSchema], such as Pet::class, or a schema name', $options['list']->valueToText()),
                $options['list']->location,
            )];
        }
        if (is_array($items)) {
            return $items;
        }
        $name = (new AttributeArguments($options, $value->location))->nameArgument('name');
        if ($name instanceof Diagnostic) {
            return [$name];
        }
        $list = SchemaNames::listToNamedSchema($items->schema, $name, $value->location);

        return new HandlerBody(new Body($list->name, $value->location), $list);
    }

    /**
     * The entries of `[Pet::class]` or `['list' => Pet::class, 'name' => '…']`, or null for any other array.
     *
     * @return array{list: ConstantValue, name?: ConstantValue}|null
     */
    private static function arrayToListOptions(ConstantArray $array): ?array
    {
        if (count($array->items) === 1 && $array->items[0]->key === null) {
            return ['list' => $array->items[0]->value];
        }
        $options = [];
        foreach ($array->items as $item) {
            $key = $item->key?->value;
            if (($key !== 'list' && $key !== 'name') || isset($options[$key])) {
                return null;
            }
            $options[$key] = $item->value;
        }
        if (!isset($options['list'])) {
            return null;
        }

        return $options;
    }

    private static function unreadableBody(ConstantValue $value): Diagnostic
    {
        return new Diagnostic(
            sprintf('cannot read %s as a body: write a class with #[BidirektSchema], a schema name, null, [Pet::class] or [\'list\' => Pet::class, \'name\' => \'<name>\']', $value->valueToText()),
            $value->location,
        );
    }
}
