<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Writer\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlExtra;
use Bidirekt\PhpSdk\Writer\YamlMap;

final class FieldExtraToYaml
{
    /**
     * `type: scalar` with its `name` in place of the node's type, and `arguments` beside it.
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
    }
}
