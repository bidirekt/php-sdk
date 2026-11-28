<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader;

use Bidirekt\PhpSdk\Model\Declarations;
use Bidirekt\PhpSdk\Model\Diagnostic;

final class ReadResult
{
    /**
     * @param list<Diagnostic> $errors
     * @param list<Diagnostic> $warnings
     */
    public function __construct(
        public Declarations $declarations,
        public array $errors,
        public array $warnings,
    ) {}
}
