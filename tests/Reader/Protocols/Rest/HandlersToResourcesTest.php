<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Tests\Reader\Protocols\Rest;

use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\SourceLocation;
use Bidirekt\PhpSdk\Reader\Protocols\Rest\HandlersToResources;
use PHPUnit\Framework\TestCase;

final class HandlersToResourcesTest extends TestCase
{
    private const LOCATION_FILE = 'pets.php';

    public function testAcceptsAnUppercaseMethod(): void
    {
        self::assertNull(HandlersToResources::methodToUppercaseError('PATCH', new SourceLocation(self::LOCATION_FILE, 3)));
    }

    public function testRejectsAMethodNotInUppercase(): void
    {
        self::assertEquals(
            new Diagnostic('method "Post" must be uppercase: write "POST"', new SourceLocation(self::LOCATION_FILE, 3)),
            HandlersToResources::methodToUppercaseError('Post', new SourceLocation(self::LOCATION_FILE, 3)),
        );
    }

    public function testAcceptsAStatusWrittenAsANumber(): void
    {
        self::assertNull(HandlersToResources::statusToNumberError('204', new SourceLocation(self::LOCATION_FILE, 3)));
    }

    public function testRejectsAStatusThatIsNotANumber(): void
    {
        self::assertEquals(
            new Diagnostic('response status "2xx" must be a number: write the status code, as 200', new SourceLocation(self::LOCATION_FILE, 3)),
            HandlersToResources::statusToNumberError('2xx', new SourceLocation(self::LOCATION_FILE, 3)),
        );
    }

    public function testRejectsAStatusWithALeadingZero(): void
    {
        self::assertEquals(
            new Diagnostic('response status "0200" must be written as 200', new SourceLocation(self::LOCATION_FILE, 3)),
            HandlersToResources::statusToNumberError('0200', new SourceLocation(self::LOCATION_FILE, 3)),
        );
    }
}
