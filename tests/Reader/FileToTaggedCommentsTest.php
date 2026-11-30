<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Tests\Reader;

use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Reader\CommentTag;
use Bidirekt\PhpSdk\Reader\FileToTaggedComments;
use Bidirekt\PhpSdk\Reader\ParsedFile;
use Bidirekt\PhpSdk\Reader\PhpFileToParsed;
use Bidirekt\PhpSdk\Reader\TaggedComments;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Function_;
use PHPUnit\Framework\TestCase;

final class FileToTaggedCommentsTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $this->path = sys_get_temp_dir() . '/php-sdk-tagged-comments-' . bin2hex(random_bytes(6)) . '.php';
    }

    protected function tearDown(): void
    {
        @unlink($this->path);
    }

    public function testReadsEachTagAtTheStartOfADocblockLineWithItsLine(): void
    {
        $read = $this->read("<?php\n/**\n * Finds a pet.\n *\n * @bidirekt rest provides GET /pets/*\n * @param string \$id\n * @bidirekt response 200 Pet\n */\nfunction findPet(string \$id) {}\n");

        self::assertCount(1, $read->comments);
        self::assertInstanceOf(Function_::class, $read->comments[0]->element);
        self::assertSame(
            [['rest', ['provides', 'GET', '/pets/*'], 5], ['response', ['200', 'Pet'], 7]],
            self::tagsToRows($read->comments[0]->tags),
        );
        self::assertSame(['rest', 'rest'], array_map(static fn(CommentTag $tag): ?string => $tag->protocol, $read->comments[0]->tags));
        self::assertSame([true, false], array_map(static fn(CommentTag $tag): bool => $tag->isHandler(), $read->comments[0]->tags));
    }

    public function testIgnoresTagsOutsideDocblocksAndInTheMiddleOfALine(): void
    {
        $read = $this->read("<?php\n/* @bidirekt rest provides GET /a */\nfunction a() {}\n// @bidirekt rest provides GET /b\nfunction b() {}\n# @bidirekt rest provides GET /c\nfunction c() {}\n/** See @bidirekt rest provides GET /d */\nfunction d() {}\n");

        self::assertSame([], $read->comments);
        self::assertSame([], $read->errors);
    }

    public function testATagRunsUntilTheNextTagAndTheEscapeReadsAsTheCommentEnd(): void
    {
        $read = $this->read("<?php\n/** @bidirekt rest provides GET /pets/*\\/photos\n *   extra\n * @bidirekt field description=\"Shown on the card\" union={card: Card, pix: Pix} */\nfunction photos() {}\n");

        self::assertSame(
            [['rest', ['provides', 'GET', '/pets/*/photos', 'extra'], 2], ['field', ['description="Shown on the card"', 'union={card: Card, pix: Pix}'], 4]],
            self::tagsToRows($read->comments[0]->tags),
        );
    }

    public function testAnAtSignInsideClosedQuotesDoesNotEndTheTagAndAForeignTagAfterThemDoes(): void
    {
        $read = $this->read("<?php\n/**\n * @bidirekt field description=\"mail me @home\"\n * @bidirekt field description=\"ask @vet\" @see Owner\n * @bidirekt field description=\"seen at\n *   noon @daily\" @since 2\n * @bidirekt field description=\"open @home\n */\nfunction pets() {}\n");

        self::assertSame(
            [
                ['field', ['description="mail me @home"'], 3],
                ['field', ['description="ask @vet"'], 4],
                ['field', ["description=\"seen at\nnoon @daily\""], 5],
                ['field', ['description="open'], 7],
            ],
            self::tagsToRows($read->comments[0]->tags),
        );
        self::assertSame(
            'cannot read "@bidirekt field description="open": remove the quotes, only description="<text>" takes them',
            $read->comments[0]->tags[3]->error?->message,
        );
    }

    public function testBindsADocblockBeforeAClosurePassedToACallToTheClosureAndAboveARouteCallToTheStatement(): void
    {
        $read = $this->read("<?php\n/** @bidirekt rest provides GET /a */\n\$app->get('/a', fn () => 1);\n\$app->get('/b', /** @bidirekt rest provides GET /b */ function () {});\n");

        self::assertInstanceOf(Expression::class, $read->comments[0]->element);
        self::assertInstanceOf(Closure::class, $read->comments[1]->element);
    }

    public function testErrorsOnAMissingOrUnknownKeywordAndMarksQuotedArguments(): void
    {
        $read = $this->read("<?php\n/**\n * @bidirekt\n * @bidirekt handles GET /pets\n * @bidirekt rest provides GET \"/pets\"\n */\nfunction pets() {}\n");

        self::assertSame(
            [
                [3, '"@bidirekt" needs a keyword: use rest, request, response, graphql, arguments, returns, graph, schema or field'],
                [4, 'unknown tag "@bidirekt handles": use rest, request, response, graphql, arguments, returns, graph, schema or field'],
            ],
            array_map(static fn(Diagnostic $error): array => [$error->location->line ?? 0, $error->message], $read->errors),
        );
        self::assertSame(
            'cannot read "@bidirekt rest provides GET "/pets"": remove the quotes, only description="<text>" takes them',
            $read->comments[0]->tags[0]->error?->message,
        );
    }

    public function testReadsAProtocolFieldTagAsAFieldOfThatProtocol(): void
    {
        $read = $this->read("<?php\nclass Pet\n{\n    /** @bidirekt graphql field scalar=DateTime */\n    public string \$bornAt;\n}\n");

        $tag = $read->comments[0]->tags[0];
        self::assertSame(['field', 'graphql', null, ['scalar=DateTime']], [$tag->keyword, $tag->vocabulary, $tag->protocol, $tag->arguments]);
        self::assertSame('@bidirekt graphql field scalar=DateTime', $tag->tagToText());
    }

    public function testErrorsOnAFormerKeywordWithItsNewName(): void
    {
        $read = $this->read("<?php\n/**\n * @bidirekt provides GET /pets\n * @bidirekt consumes payments POST /charges\n */\nfunction pets() {}\n");

        self::assertSame(
            [
                [3, 'unknown tag "@bidirekt provides": write "@bidirekt rest provides"'],
                [4, 'unknown tag "@bidirekt consumes": write "@bidirekt rest consumes"'],
            ],
            array_map(static fn(Diagnostic $error): array => [$error->location->line ?? 0, $error->message], $read->errors),
        );
    }

    public function testReadsADocblockWithCrlfLineEndingsAsOneWithLf(): void
    {
        $code = "<?php\n/**\n * @example\n * @bidirekt rest provides GET /example\n * @return void\n * @bidirekt rest provides GET /pets/*\n *   extra\n * @see the docs. @bidirekt response 200\n */\nfunction findPet() {}\n/** @bidirekt rest provides GET /end */\n";
        $lf = $this->read($code);
        $crlf = $this->read(str_replace("\n", "\r\n", $code));

        self::assertSame([['rest', ['provides', 'GET', '/pets/*', 'extra'], 6]], self::tagsToRows($crlf->comments[0]->tags));
        self::assertSame(self::tagsToRows($lf->comments[0]->tags), self::tagsToRows($crlf->comments[0]->tags));
        self::assertSame(self::diagnosticsToRows($lf->warnings), self::diagnosticsToRows($crlf->warnings));
        self::assertSame(
            [
                [4, '"@bidirekt rest" is inside an @example, so it is not read: move it above the @example'],
                [8, '"@bidirekt response" is not at the start of a comment line, so it is not read: start the line with it'],
                [11, 'this comment is not above a statement or declaration, so its "@bidirekt" tags are not read: move it above the statement or declaration, before its attributes'],
            ],
            self::diagnosticsToRows($crlf->warnings),
        );
    }

    private function read(string $code): TaggedComments
    {
        file_put_contents($this->path, $code);
        $file = (new PhpFileToParsed())->codeToParsed($this->path, (string) file_get_contents($this->path));
        self::assertInstanceOf(ParsedFile::class, $file);

        return FileToTaggedComments::fileToTaggedComments($file);
    }

    /**
     * @param list<CommentTag> $tags
     * @return list<array{string, list<string>, int}>
     */
    private static function tagsToRows(array $tags): array
    {
        return array_map(static fn(CommentTag $tag): array => [$tag->keyword, $tag->arguments, $tag->location->line ?? 0], $tags);
    }

    /**
     * @param list<Diagnostic> $diagnostics
     * @return list<array{int, string}>
     */
    private static function diagnosticsToRows(array $diagnostics): array
    {
        return array_map(static fn(Diagnostic $diagnostic): array => [$diagnostic->location->line ?? 0, $diagnostic->message], $diagnostics);
    }
}
