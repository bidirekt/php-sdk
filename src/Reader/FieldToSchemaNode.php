<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader;

use Bidirekt\PhpSdk\Model\ArrayNode;
use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\MapNode;
use Bidirekt\PhpSdk\Model\SchemaNode;
use Bidirekt\PhpSdk\Model\SourceLocation;
use Bidirekt\PhpSdk\Model\UnionNode;

/**
 * A field's schema node: the declared `type` when there is one, else its native type, with the PHPDoc
 * read only where PHP does not say the type (an array's items, a property without a native type).
 */
final class FieldToSchemaNode
{
    private PhpDocToWrittenType $docs;

    public function __construct(
        public TypeToSchemaNode $types,
        private DeclaredTypeToSchemaNode $declared,
    ) {
        $this->docs = new PhpDocToWrittenType();
    }

    /**
     * @param SourceLocation $location the field's, where every error about its type points
     * @param SchemaNode|null $leaf the type a protocol's option puts in place of the field's own
     * @return SchemaNode|list<Diagnostic>
     */
    public function fieldToSchemaNode(FieldSource $field, AttributeArguments $arguments, ClassScope $scope, SourceLocation $location, AnnotationForm $form, ?SchemaNode $leaf): SchemaNode|array
    {
        $declared = $this->declared->argumentsToSchemaNode($arguments, $location, $form->fieldAnnotation);
        if (is_array($declared)) {
            return $declared;
        }

        return $this->declaredToSchemaNode($field, $declared, $scope, $location, $form, $leaf);
    }

    /**
     * The node with the leaf at the bottom of its lists, or the leaf in its place.
     */
    public static function withLeaf(SchemaNode $node, ?SchemaNode $leaf): SchemaNode
    {
        if ($leaf === null) {
            return $node;
        }
        if ($node instanceof ArrayNode) {
            $node->items = self::withLeaf($node->items, $leaf);

            return $node;
        }
        $shaped = clone $leaf;
        $shaped->nullable = $node->nullable;
        $shaped->optional = $node->optional;

        return $shaped;
    }

    /**
     * @param SchemaNode|null $declared the type the annotation declares, null when it declares none
     * @param SourceLocation $location the field's, where every error about its type points
     * @param SchemaNode|null $leaf the type a protocol's option puts in place of the field's own
     * @return SchemaNode|list<Diagnostic>
     */
    public function declaredToSchemaNode(FieldSource $field, ?SchemaNode $declared, ClassScope $scope, SourceLocation $location, AnnotationForm $form, ?SchemaNode $leaf = null): SchemaNode|array
    {
        $doc = $this->fieldToDocType($field, $location);
        $native = null;
        if ($field->nativeType !== null) {
            $native = $this->docs->textToWrittenType($field->nativeType, $field->names);
            if ($native === null) {
                return [new Diagnostic(sprintf('cannot translate "%s" to a contract type: declare it with %s', $field->nativeType, $form->declareType), $location)];
            }
        }
        if ($declared !== null && !$declared instanceof UnionNode) {
            $flags = $native;
            if ($flags === null && $doc instanceof WrittenType) {
                $flags = $doc;
            }
            $declared = self::withLeaf($declared, $leaf);
            $declared->nullable = $flags !== null && TypeToSchemaNode::isNullable($flags->node);

            return $declared;
        }
        $written = $native;
        $arrayNative = null;
        if ($native === null || self::isArray($native)) {
            if ($doc instanceof Diagnostic) {
                return [$doc];
            }
            if ($doc !== null) {
                $written = $doc;
                $arrayNative = $native;
            }
        }
        if ($written === null) {
            if ($declared !== null) {
                return $declared;
            }
            if ($leaf !== null) {
                return clone $leaf;
            }

            return [new Diagnostic(
                sprintf('cannot read the type of "%s": write its type or declare it with %s', $field->member, $form->declareType),
                $location,
            )];
        }
        $node = $this->types->writtenToSchemaNode(new TypeContext($written, $declared, $scope, $location, $form, $field->docblock, $leaf));
        if (is_array($node) || $arrayNative === null) {
            return $node;
        }
        if (!$node instanceof ArrayNode && !$node instanceof MapNode) {
            return [new Diagnostic(
                sprintf('cannot translate "%s" with the @var "%s": write the type of its items, as in @var list<T> or array<string, T>', $arrayNative->textOf($arrayNative->node), $written->textOf($written->node)),
                $location,
            )];
        }
        $node->nullable = TypeToSchemaNode::isNullable($arrayNative->node);

        return $node;
    }

    private function fieldToDocType(FieldSource $field, SourceLocation $location): WrittenType|Diagnostic|null
    {
        $var = $this->docs->docToVarType($field->varDoc, $field->member, $field->names, $location);
        $param = $this->docs->docToParamType($field->constructorDoc, $field->member, $field->names, $location);
        if ($var instanceof Diagnostic || $param === null) {
            return $var;
        }
        if ($param instanceof Diagnostic || $var === null) {
            return $param;
        }
        if ($var->typeToResolvedText() !== $param->typeToResolvedText()) {
            return new Diagnostic(
                sprintf('"%s" has a @var "%s" and a @param "%s" that differ: keep one of them', $field->member, $var->textOf($var->node), $param->textOf($param->node)),
                $location,
            );
        }

        return $var;
    }

    private static function isArray(WrittenType $native): bool
    {
        $type = TypeToSchemaNode::withoutNull($native->node);

        return $type !== null && TypeToSchemaNode::isArrayKeyword($type);
    }
}
