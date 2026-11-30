<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader\Protocols\Graphql;

use Bidirekt\PhpSdk\BidirektGraph;
use Bidirekt\PhpSdk\BidirektGraphqlConsumer;
use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\EnumNode;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\Graph;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlBlock;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\ReturnedType;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\Returns;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\SchemaUse;
use Bidirekt\PhpSdk\Model\SideBlock;
use Bidirekt\PhpSdk\Reader\AttributeArguments;
use Bidirekt\PhpSdk\Reader\ConstantArray;
use Bidirekt\PhpSdk\Reader\ConstantExpressionToValue;
use Bidirekt\PhpSdk\Reader\ConstantValue;
use Bidirekt\PhpSdk\Reader\DeclaredTypeToSchemaNode;
use Bidirekt\PhpSdk\Reader\FileSummary;
use Bidirekt\PhpSdk\Reader\ProtocolRead;
use Bidirekt\PhpSdk\Reader\SdkAttribute;
use Bidirekt\PhpSdk\Reader\SdkAttributes;
use Bidirekt\PhpSdk\Reader\TypeToSchemaNode;

/**
 * Reads `#[BidirektGraphqlConsumer]` on methods, functions, closures and arrow functions into the calls a service
 * makes, and `#[BidirektGraph]` on classes into the graph it is a subgraph of.
 */
final class AttributesToBlocks
{
    private const LIST_KEYS = ['list', 'nullable', 'nullableItems', 'name'];

    private const NULLABLE_KEYS = ['nullable', 'name'];

    private const SCALAR_KEYS = ['scalar', 'name'];

    private const PRIMITIVE_KEYS = ['type', 'name'];

    private const ENUM_KEYS = ['enum', 'name'];

    private const UNION_KEYS = ['union', 'name'];

    private const WRAPPER_PLACES = ['nullable' => '"nullable"', 'list' => 'the list'];

    public function __construct(
        private ConstantExpressionToValue $evaluator,
        private TypeToSchemaNode $types,
        private DeclaredTypeToSchemaNode $declaredTypes,
    ) {}

    /**
     * @param list<FileSummary> $files the project files that mention the SDK
     */
    public function filesToBlocks(array $files): ProtocolRead
    {
        $read = new ProtocolRead();
        foreach ($files as $file) {
            foreach ($file->handlers as $attributes) {
                foreach ($attributes as $attribute) {
                    if ($attribute->class === BidirektGraphqlConsumer::class) {
                        $this->consumerToRead($attribute, $read);
                    }
                }
            }
            foreach ($file->classes as $class) {
                foreach ($class->attributes as $attribute) {
                    if ($attribute->class === BidirektGraph::class) {
                        $this->graphToRead($attribute, $read);
                    }
                }
            }
        }

        return $read;
    }

    private function consumerToRead(SdkAttribute $attribute, ProtocolRead $read): void
    {
        $what = sprintf('#[%s]', $attribute->name);
        $arguments = $this->evaluator->argumentsToNamed($attribute->arguments, SdkAttributes::classToParameters($attribute->class), $what, $attribute->location);
        if (is_array($arguments)) {
            array_push($read->errors, ...$arguments);

            return;
        }
        $provider = $arguments->stringArgument('provider') ?? new Diagnostic(sprintf('%s must declare "provider"', $what), $attribute->location);
        $operation = self::argumentsToOperation($arguments, $what);
        $argumentsUse = null;
        if (isset($arguments->values['arguments'])) {
            $argumentsUse = $this->valueToSchemaUse($arguments->values['arguments']);
        }
        $returnsValue = $arguments->values['returns'] ?? null;
        $returns = new Diagnostic(sprintf('%s must declare "returns"', $what), $attribute->location);
        if ($returnsValue !== null) {
            $returns = $this->valueToReturns($returnsValue);
        }
        $errors = self::valuesToErrors([$provider, $operation, $argumentsUse, $returns]);
        array_push($read->errors, ...$errors);
        if ($errors !== [] || !is_string($provider) || !is_array($operation) || !$returns instanceof Returns || !($argumentsUse === null || $argumentsUse instanceof SchemaUse)) {
            return;
        }
        [$kind, $name] = $operation;
        (new ConsumedOperation($provider, $kind, $name, $argumentsUse, $returns, $returnsValue->location, $attribute->location))->addToRead($read);
    }

    /**
     * @param list<mixed> $values what the options read, each a Diagnostic or a list of them when it cannot be read
     * @return list<Diagnostic>
     */
    private static function valuesToErrors(array $values): array
    {
        $errors = [];
        foreach ($values as $value) {
            if ($value instanceof Diagnostic) {
                $errors[] = $value;
            }
            if (is_array($value)) {
                foreach ($value as $error) {
                    if ($error instanceof Diagnostic) {
                        $errors[] = $error;
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * @return array{'query'|'mutation', string}|Diagnostic
     */
    private static function argumentsToOperation(AttributeArguments $arguments, string $what): array|Diagnostic
    {
        $query = $arguments->nameArgument('query');
        if ($query instanceof Diagnostic) {
            return $query;
        }
        $mutation = $arguments->nameArgument('mutation');
        if ($mutation instanceof Diagnostic) {
            return $mutation;
        }
        if ($query !== null && $mutation !== null) {
            return new Diagnostic(sprintf('%s declares both "query" and "mutation": write one', $what), $arguments->location);
        }
        if ($query !== null) {
            return ['query', $query];
        }
        if ($mutation !== null) {
            return ['mutation', $mutation];
        }

        return new Diagnostic(sprintf('%s must declare "query" or "mutation"', $what), $arguments->location);
    }

    private function graphToRead(SdkAttribute $attribute, ProtocolRead $read): void
    {
        $what = sprintf('#[%s]', $attribute->name);
        $arguments = $this->evaluator->argumentsToNamed($attribute->arguments, SdkAttributes::classToParameters($attribute->class), $what, $attribute->location);
        if (is_array($arguments)) {
            array_push($read->errors, ...$arguments);

            return;
        }
        $name = $arguments->requiredNameArgument('name', sprintf('%s needs the graph name: write %s(\'<name>\')]', $what, substr($what, 0, -1)));
        if ($name instanceof Diagnostic) {
            $read->errors[] = $name;

            return;
        }
        $read->blocks[] = new SideBlock(null, new GraphqlBlock([], new Graph($name, $attribute->location)));
    }

    /**
     * @return SchemaUse|list<Diagnostic>
     */
    private function valueToSchemaUse(ConstantValue $value): SchemaUse|array
    {
        $ref = $this->types->valueToRefNode($value);
        if (is_array($ref)) {
            return $ref;
        }
        if ($ref === null) {
            return [new Diagnostic(
                sprintf('cannot read %s as "arguments": write a class with #[BidirektSchema], such as PetArgs::class, or a schema name', $value->valueToText()),
                $value->location,
            )];
        }

        return new SchemaUse($ref->schema, $value->location);
    }

    /**
     * @return Returns|Diagnostic|list<Diagnostic>
     */
    private function valueToReturns(ConstantValue $value): Returns|Diagnostic|array
    {
        if (is_string($value->value) && str_ends_with($value->value, '[]')) {
            $type = ReturnedType::primitiveFromText(substr($value->value, 0, -2));
            if ($type === null) {
                return self::unreadableReturns($value);
            }

            return new Returns('list', $type);
        }
        if ($value->value instanceof ConstantArray) {
            $array = $value->value;
            if (count($array->items) === 1 && $array->items[0]->key === null) {
                $type = $this->valueToReturnedType($array->items[0]->value, 'list');
                if (!$type instanceof ReturnedType) {
                    return $type;
                }

                return new Returns('list', $type);
            }
            $options = self::arrayToOptions($array);
            if ($options === null) {
                return self::unreadableReturns($value);
            }
            if (isset($options['list'])) {
                return $this->optionsToList($options, $value);
            }
            if (isset($options['nullable'])) {
                return $this->optionsToNullable($options, $value);
            }
            if (isset($options['scalar']) && self::hasOnlyKeys($options, self::SCALAR_KEYS)) {
                return self::optionsToNamedType($options, $value, self::optionsToScalar($options, $value, null));
            }
            if (isset($options['type']) && self::hasOnlyKeys($options, self::PRIMITIVE_KEYS)) {
                return self::optionsToNamedType($options, $value, self::optionsToPrimitive($options, $value));
            }
        }
        $type = $this->valueToReturnedType($value, null);
        if (!$type instanceof ReturnedType) {
            return $type;
        }

        return new Returns('type', $type);
    }

    /**
     * @param array<string, ConstantValue> $options
     * @return Returns|Diagnostic|list<Diagnostic>
     */
    private function optionsToList(array $options, ConstantValue $value): Returns|Diagnostic|array
    {
        if (!self::hasOnlyKeys($options, self::LIST_KEYS)) {
            return self::unreadableReturns($value);
        }
        $type = $this->valueToReturnedType($options['list'], 'list');
        if (!$type instanceof ReturnedType) {
            return $type;
        }
        $arguments = new AttributeArguments($options, $value->location);
        $nullable = $arguments->boolArgument('nullable');
        $nullableItems = $arguments->boolArgument('nullableItems');
        $name = $arguments->nameArgument('name');
        foreach ([$nullable, $nullableItems, $name] as $option) {
            if ($option instanceof Diagnostic) {
                return $option;
            }
        }

        return new Returns('list', $type, $nullable === true, $nullableItems === true, is_string($name) ? $name : null);
    }

    /**
     * @param array<string, ConstantValue> $options
     * @return Returns|Diagnostic|list<Diagnostic>
     */
    private function optionsToNullable(array $options, ConstantValue $value): Returns|Diagnostic|array
    {
        if (!self::hasOnlyKeys($options, self::NULLABLE_KEYS)) {
            return self::unreadableReturns($value);
        }
        $type = $this->valueToReturnedType($options['nullable'], 'nullable');
        if (!$type instanceof ReturnedType) {
            return $type;
        }
        $name = (new AttributeArguments($options, $value->location))->nameArgument('name');
        if ($name instanceof Diagnostic) {
            return $name;
        }

        return new Returns('nullable', $type, name: $name);
    }

    /**
     * @param array<string, ConstantValue> $options
     */
    private static function optionsToNamedType(array $options, ConstantValue $value, ReturnedType|Diagnostic $type): Returns|Diagnostic
    {
        if ($type instanceof Diagnostic) {
            return $type;
        }
        $name = (new AttributeArguments($options, $value->location))->nameArgument('name');
        if ($name instanceof Diagnostic) {
            return $name;
        }

        return new Returns('type', $type, name: $name);
    }

    /**
     * @param array<string, ConstantValue> $options
     */
    private static function optionsToPrimitive(array $options, ConstantValue $value): ReturnedType|Diagnostic
    {
        $written = $options['type']->value;
        if (!is_string($written)) {
            return self::unreadableReturns($value);
        }

        return ReturnedType::primitiveFromText($written) ?? self::unreadableReturns($value);
    }

    /**
     * @param 'nullable'|'list'|null $wrapper what the type is inside of
     * @return ReturnedType|Diagnostic|list<Diagnostic>
     */
    private function valueToReturnedType(ConstantValue $value, ?string $wrapper): ReturnedType|Diagnostic|array
    {
        if (is_string($value->value) && $value->value !== '') {
            return ReturnedType::primitiveFromText($value->value) ?? ReturnedType::schema($value->value);
        }
        if (!$value->value instanceof ConstantArray) {
            $ref = $this->types->valueToRefNode($value);
            if ($ref === null) {
                return self::unreadableReturns($value);
            }
            if (is_array($ref)) {
                return $ref;
            }

            return ReturnedType::schema($ref->schema);
        }
        $options = self::arrayToOptions($value->value);
        if ($options === null) {
            return self::unreadableReturns($value);
        }
        if (isset($options['scalar']) && self::hasOnlyKeys($options, self::SCALAR_KEYS)) {
            return self::optionsToScalar($options, $value, $wrapper);
        }
        if (isset($options['enum']) && self::hasOnlyKeys($options, self::ENUM_KEYS)) {
            return self::optionsToEnum($options, $value);
        }
        if (isset($options['union']) && self::hasOnlyKeys($options, self::UNION_KEYS)) {
            return $this->optionsToUnion($options, $value);
        }

        return self::unreadableReturns($value);
    }

    /**
     * @param array<string, ConstantValue> $options
     * @param 'nullable'|'list'|null $wrapper
     */
    private static function optionsToScalar(array $options, ConstantValue $value, ?string $wrapper): ReturnedType|Diagnostic
    {
        $arguments = new AttributeArguments($options, $value->location);
        $scalar = $arguments->nameArgument('scalar');
        if ($scalar instanceof Diagnostic) {
            return $scalar;
        }
        if ($scalar === null) {
            return self::unreadableReturns($value);
        }
        if ($wrapper === null || !isset($options['name'])) {
            return ReturnedType::scalar($scalar);
        }
        $name = $arguments->nameArgument('name');
        if ($name instanceof Diagnostic) {
            return $name;
        }

        return new Diagnostic(
            sprintf('a scalar\'s "name" goes on %s: write [\'%s\' => [\'scalar\' => \'%s\'], \'name\' => \'%s\']', self::WRAPPER_PLACES[$wrapper], $wrapper, $scalar, $name),
            $value->location,
        );
    }

    /**
     * @param array<string, ConstantValue> $options
     */
    private static function optionsToEnum(array $options, ConstantValue $value): ReturnedType|Diagnostic
    {
        $written = $options['enum'];
        $members = [];
        $items = $written->value instanceof ConstantArray ? $written->value->items : null;
        foreach ($items ?? [] as $item) {
            if ($item->key !== null || !is_string($item->value->value)) {
                $items = null;

                break;
            }
            $members[] = $item->value->value;
        }
        if ($items === null) {
            return new Diagnostic('"enum" must be a list of strings written in place', $written->location);
        }
        $name = (new AttributeArguments($options, $value->location))->nameArgument('name');
        if ($name instanceof Diagnostic) {
            return $name;
        }
        if ($name === null) {
            return new Diagnostic('an enum in "returns" needs a name: write [\'enum\' => [...], \'name\' => \'<name>\']', $value->location);
        }

        return ReturnedType::schema($name, new EnumNode($members));
    }

    /**
     * @param array<string, ConstantValue> $options
     * @return ReturnedType|Diagnostic|list<Diagnostic>
     */
    private function optionsToUnion(array $options, ConstantValue $value): ReturnedType|Diagnostic|array
    {
        $union = $this->declaredTypes->unionToNode($options['union']);
        if (is_array($union)) {
            return $union;
        }
        $name = (new AttributeArguments($options, $value->location))->nameArgument('name');
        if ($name instanceof Diagnostic) {
            return $name;
        }
        if ($name === null) {
            return new Diagnostic('a union in "returns" needs a name: write [\'union\' => [...], \'name\' => \'<name>\']', $value->location);
        }

        return ReturnedType::schema($name, $union);
    }

    /**
     * The entries of an array keyed by option, or null when one has no string key or is written twice.
     *
     * @return array<string, ConstantValue>|null
     */
    private static function arrayToOptions(ConstantArray $array): ?array
    {
        $options = [];
        foreach ($array->items as $item) {
            $key = $item->key?->value;
            if (!is_string($key) || isset($options[$key])) {
                return null;
            }
            $options[$key] = $item->value;
        }

        return $options;
    }

    /**
     * @param array<string, ConstantValue> $options
     * @param list<string> $keys
     */
    private static function hasOnlyKeys(array $options, array $keys): bool
    {
        return array_diff(array_keys($options), $keys) === [];
    }

    private static function unreadableReturns(ConstantValue $value): Diagnostic
    {
        return new Diagnostic(
            sprintf(
                'cannot read %s as returns: write a class with #[BidirektSchema], a schema name, a primitive such as \'boolean\', [\'type\' => \'<primitive>\', \'name\' => \'<name>\'], [Pet::class], [\'list\' => Pet::class], [\'nullable\' => Pet::class], [\'scalar\' => \'<name>\'], [\'enum\' => [...], \'name\' => \'<name>\'] or [\'union\' => [...], \'name\' => \'<name>\']',
                $value->valueToText(),
            ),
            $value->location,
        );
    }
}
