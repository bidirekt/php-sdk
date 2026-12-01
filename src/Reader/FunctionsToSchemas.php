<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader;

use Bidirekt\PhpSdk\BidirektSchema;
use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\NamedSchema;
use Bidirekt\PhpSdk\Model\ObjectNode;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlExtra;
use PhpParser\Node\FunctionLike;

/**
 * Reads the `#[BidirektSchema(name:, fields:)]` on methods, functions, closures and arrow functions into
 * schemas, each where it is written: one in a trait or a parent counts once.
 */
final class FunctionsToSchemas
{
    public function __construct(
        private ConstantExpressionToValue $evaluator,
        private FieldsToProperties $declaredFields,
    ) {}

    /**
     * The methods, functions, closures and arrow functions of a file, in the order they are written.
     *
     * @return list<FunctionLike>
     */
    public static function fileToFunctions(ParsedFile $file): array
    {
        return $file->nodes->functionLikes;
    }

    /**
     * @param list<FileSummary> $files the project files that mention the SDK
     * @return array{list<NamedSchema>, list<Diagnostic>}
     */
    public function filesToSchemas(array $files): array
    {
        $schemas = [];
        $errors = [];
        foreach ($files as $file) {
            foreach ($file->handlers as $attributes) {
                foreach ($attributes as $attribute) {
                    if ($attribute->class !== BidirektSchema::class) {
                        continue;
                    }
                    [$schema, $schemaErrors] = $this->attributeToSchema($attribute);
                    array_push($errors, ...$schemaErrors);
                    if ($schema !== null) {
                        $schemas[] = $schema;
                    }
                }
            }
        }

        return [$schemas, $errors];
    }

    /**
     * A schema declared on a handler, or on any method or function: named by `name`, its fields from `fields:`.
     * Once named, it is declared even with errors in its fields, so the references to it still resolve.
     *
     * @return array{NamedSchema|null, list<Diagnostic>}
     */
    private function attributeToSchema(SdkAttribute $attribute): array
    {
        $arguments = $this->evaluator->argumentsToNamedAndErrors($attribute->arguments, SdkAttributes::classToParameters(BidirektSchema::class), '#[BidirektSchema]', $attribute->location);
        $errors = $arguments->errors;
        if ($errors !== [] && !isset($arguments->values['name'])) {
            return [null, $errors];
        }
        $name = $arguments->requiredNameArgument(
            'name',
            '#[BidirektSchema] on a method or function must declare "name": write #[BidirektSchema(name: \'<name>\', fields: [new BidirektField(\'<field>\', type: …)])]',
        );
        if ($name instanceof Diagnostic) {
            return [null, [...$errors, $name]];
        }
        $graphqlType = $arguments->nameArgument('graphqlType');
        if ($graphqlType instanceof Diagnostic) {
            $errors[] = $graphqlType;
            $graphqlType = null;
        }
        $properties = [];
        if (isset($arguments->values['fields'])) {
            [$properties, $fieldErrors] = $this->declaredFields->fieldsToProperties($arguments->values['fields']);
            array_push($errors, ...$fieldErrors);
        }
        if ($properties === [] && $errors === []) {
            $errors[] = new Diagnostic(sprintf('schema "%s" has no field: declare at least one field in "fields"', $name), $attribute->location);
        }

        return [new NamedSchema($name, GraphqlExtra::nodeToTyped(new ObjectNode($properties), $graphqlType), $attribute->location), $errors];
    }
}
