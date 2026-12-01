<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Writer\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlExtra;
use Bidirekt\PhpSdk\Writer\YamlMap;

final class FieldExtraToYaml
{
    /**
     * `type: scalar` with its `name` in place of the node's type, `arguments` beside it, and a schema's `name`.
     */
    public static function extraToYaml(GraphqlExtra $extra, YamlMap $fields): void
    {
        if ($extra->scalar !== null) {
            $fields->set('type', 'scalar');
            $fields->add('name', $extra->scalar);
        }
        if ($extra->arguments !== null) {
            $fields->add('arguments', $extra->arguments);
        }
        if ($extra->graphqlType !== null) {
            $fields->add('name', $extra->graphqlType);
        }
    }
}
