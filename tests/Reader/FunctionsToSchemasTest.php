<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Tests\Reader;

use Bidirekt\PhpSdk\Reader\FunctionsToSchemas;
use Bidirekt\PhpSdk\Reader\ParsedFile;
use Bidirekt\PhpSdk\Reader\PhpFileToParsed;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use PHPUnit\Framework\TestCase;

final class FunctionsToSchemasTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir() . '/php-sdk-functions-' . bin2hex(random_bytes(6)) . '.php';
    }

    protected function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    public function testFindsEveryKindOfHandlerInWrittenOrder(): void
    {
        file_put_contents($this->file, <<<'PHP'
            <?php

            trait FindsPets
            {
                public function find(): void {}
            }

            function residents(): array
            {
                return [];
            }

            $app->get('/pets', function () {
                return #[Route] fn () => null;
            });
            PHP);
        $parsed = (new PhpFileToParsed())->codeToParsed($this->file, (string) file_get_contents($this->file));
        self::assertInstanceOf(ParsedFile::class, $parsed);

        $handlers = FunctionsToSchemas::fileToFunctions($parsed);

        self::assertSame(
            [ClassMethod::class, Function_::class, Closure::class, ArrowFunction::class],
            array_map(static fn(object $handler): string => get_class($handler), $handlers),
        );
    }
}
