<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Tests\Reader;

use Bidirekt\PhpSdk\Model\Declarations;
use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Model\NamedSchema;
use Bidirekt\PhpSdk\Model\SourceLocation;
use Bidirekt\PhpSdk\Reader\DirectoryToProject;
use Bidirekt\PhpSdk\Reader\Project;
use Bidirekt\PhpSdk\Reader\ProjectToContract;
use Bidirekt\PhpSdk\Reader\ReadResult;
use PHPUnit\Framework\TestCase;

final class ProjectToContractTest extends TestCase
{
    private string $home;

    private string $root;

    private string $homeToRestore = 'HOME';

    /**
     * The project's parent folder is the home folder for the test, so it never reads a composer.json above it.
     */
    protected function setUp(): void
    {
        $home = sys_get_temp_dir() . '/php-sdk-project-to-contract-' . bin2hex(random_bytes(6));
        mkdir($home . '/project', 0777, true);
        $this->home = (string) realpath($home);
        $this->root = $this->home . '/project';
        $previous = getenv('HOME');
        if (is_string($previous)) {
            $this->homeToRestore = 'HOME=' . $previous;
        }
        putenv('HOME=' . $this->home);
    }

    protected function tearDown(): void
    {
        putenv($this->homeToRestore);
        self::removeDirectory($this->home);
    }

    public function testReturnsOnlyTheSyntaxErrorsOfEveryFileItParses(): void
    {
        $this->write('owner.php', "<?php\n\nfinal class Owner\n{\n    #[BidirektField]\n    public string \$name;\n");
        $this->write('pet.php', "<?php\n\nfinal class Pet\n{\n    #[BidirektField]\n    public string \$broken =;\n}\n");
        $this->write('helper.php', "<?php\n\nfinal class Helper\n{\n    public string \$broken =;\n}\n");

        self::assertEquals(new ReadResult(new Declarations(), [
            new Diagnostic('syntax error: unexpected end of file: fix the code so PHP can parse it', new SourceLocation($this->root . '/owner.php', 7)),
            new Diagnostic('syntax error: unexpected token ";": fix the code so PHP can parse it', new SourceLocation($this->root . '/pet.php', 6)),
        ], []), $this->read());
    }

    public function testRejectsAnSdkAttributeWithoutUseInTheProjectFilesOnly(): void
    {
        $this->write('composer.json', '{"autoload-dev": {"psr-4": {"App\\\\Tests\\\\": "tests/"}}}');
        $this->write('src/Pet.php', "<?php\nnamespace App;\n\nfinal class Pet\n{\n    #[BidirektField]\n    public int \$petId;\n}\n");
        $this->write('tests/PetTest.php', "<?php\nnamespace App\\Tests;\n\nfinal class PetTest\n{\n    #[BidirektField]\n    public int \$petId;\n}\n");

        self::assertEquals(new ReadResult(new Declarations(), [
            new Diagnostic('#[BidirektField] resolves to "App\\BidirektField", so it is not read: write use Bidirekt\\PhpSdk\\BidirektField', new SourceLocation($this->root . '/src/Pet.php', 6)),
        ], []), $this->read());
    }

    public function testReadsAClassFromAFileThatDoesNotMentionTheSdkWhenItIsLookedUp(): void
    {
        $this->write('src/Pet.php', "<?php\nnamespace App;\n\nuse Bidirekt\\PhpSdk\\BidirektField;\nuse Bidirekt\\PhpSdk\\BidirektSchema;\n\n#[BidirektSchema]\nfinal class Pet\n{\n    #[BidirektField]\n    public Status \$status;\n}\n");
        $this->write('src/Status.php', "<?php\nnamespace App;\n\nenum Status: string\n{\n    case Sold = 'sold';\n}\n");

        $result = $this->read();

        self::assertSame([], $result->errors);
        self::assertSame(['Pet', 'Status'], array_map(static fn(NamedSchema $schema): string => $schema->name, $result->declarations->schemas));
    }

    public function testReadsTheDocblockAboveTheAttributesOnly(): void
    {
        $this->write('pet.php', "<?php\n\nuse Bidirekt\\PhpSdk\\BidirektField;\nuse Bidirekt\\PhpSdk\\BidirektSchema;\n\n#[BidirektSchema]\nfinal class Pet\n{\n    #[BidirektField]\n    /** @var list<string> */\n    public array \$tags;\n}\n");

        self::assertEquals([
            new Diagnostic("cannot translate \"array\" without the type of its items: write @var list<T> or array<string, T> in the docblock above the property and its attributes, or declare it with #[BidirektField(type: 'array', items: …)]", new SourceLocation($this->root . '/pet.php', 11)),
        ], $this->read()->errors);
    }

    private function read(): ReadResult
    {
        $project = DirectoryToProject::directoryToProject($this->root);
        self::assertInstanceOf(Project::class, $project);

        return ProjectToContract::projectToContract($project);
    }

    private static function removeDirectory(string $directory): void
    {
        foreach (array_diff((array) scandir($directory), ['.', '..']) as $entry) {
            $path = $directory . '/' . $entry;
            if (is_dir($path) && !is_link($path)) {
                self::removeDirectory($path);

                continue;
            }
            unlink($path);
        }
        rmdir($directory);
    }

    private function write(string $path, string $content): void
    {
        $file = $this->root . '/' . $path;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }
        file_put_contents($file, $content);
    }
}
