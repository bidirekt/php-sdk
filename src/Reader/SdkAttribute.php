<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader;

use Bidirekt\PhpSdk\Model\SourceLocation;

final class SdkAttribute
{
    /** @var string the SDK attribute's short name, as the SDK declares it ("BidirektField") */
    public string $name;

    /**
     * @param class-string $class one of the SDK's attribute classes
     * @param list<ArgumentSummary> $arguments
     */
    public function __construct(
        public string $class,
        public array $arguments,
        public SourceLocation $location,
    ) {
        $this->name = SchemaNaming::classToShortName($class);
    }
}
