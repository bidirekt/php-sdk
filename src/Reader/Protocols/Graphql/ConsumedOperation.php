<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader\Protocols\Graphql;

use Bidirekt\PhpSdk\Model\Protocols\Graphql\GraphqlBlock;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\Operation;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\Returns;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\ReturnsToSchema;
use Bidirekt\PhpSdk\Model\Protocols\Graphql\SchemaUse;
use Bidirekt\PhpSdk\Model\SideBlock;
use Bidirekt\PhpSdk\Model\SourceLocation;
use Bidirekt\PhpSdk\Reader\ProtocolRead;

/**
 * A call one handler declares, with an attribute or with tags, before its `returns` becomes a schema.
 */
final class ConsumedOperation
{
    /**
     * @param 'query'|'mutation' $kind
     */
    public function __construct(
        public string $provider,
        public string $kind,
        public string $name,
        public ?SchemaUse $arguments,
        public Returns $returns,
        public SourceLocation $returnsLocation,
        public SourceLocation $location,
    ) {}

    public function addToRead(ProtocolRead $read): void
    {
        [$schema, $derived] = ReturnsToSchema::returnsToSchema($this->returns, $this->returnsLocation);
        array_push($read->derived, ...$derived);
        $operation = new Operation($this->kind, $this->name, [$this->arguments], [new SchemaUse($schema, $this->returnsLocation)], $this->location);
        $read->blocks[] = new SideBlock($this->provider, new GraphqlBlock([$operation]));
    }
}
