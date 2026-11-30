<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Reader;

use Bidirekt\PhpSdk\Model\Declarations;
use Bidirekt\PhpSdk\Model\Diagnostic;
use Bidirekt\PhpSdk\Protocols\GraphqlProtocol;
use Bidirekt\PhpSdk\Protocols\RestProtocol;
use Bidirekt\PhpSdk\Reader\Protocols\Graphql\AttributesToBlocks;
use Bidirekt\PhpSdk\Reader\Protocols\Graphql\TagsToBlocks;
use Bidirekt\PhpSdk\Reader\Protocols\Rest\HandlersToResources;
use Bidirekt\PhpSdk\Reader\Protocols\Rest\TagsToResources;

final class ProjectToContract
{
    /**
     * Each project file that mentions the SDK is parsed once and read into its summary, which the later steps
     * read once every class is indexed.
     */
    public static function projectToContract(Project $project): ReadResult
    {
        $files = new ParsedFiles();
        $classes = new ClassIndex($files, $project->composer);
        $summaries = [];
        $syntaxErrors = [];
        $tagErrors = [];
        $tagWarnings = [];
        $schemaTags = new SchemaTags();
        $restTags = new ProtocolRead();
        $graphqlTags = new ProtocolRead();
        $handlerSchemas = [];
        $handlerErrors = [];
        $tagBodyClasses = new TagBodyClasses();
        $attributeErrors = [];
        $attributeWarnings = [];
        $projectFiles = ProjectToFiles::projectToFiles($project);
        foreach ($projectFiles->paths as $path) {
            $read = $files->projectFileToRead($path);
            if ($read instanceof Diagnostic) {
                $syntaxErrors[] = $read;

                continue;
            }
            if ($read instanceof UnparsedFile) {
                $classes->addUnparsedFile($read);

                continue;
            }
            $fileTagged = FileToTaggedComments::fileToTaggedComments($read);
            array_push($tagErrors, ...$fileTagged->errors);
            array_push($tagWarnings, ...$fileTagged->warnings);
            $summary = $files->addProjectFile($read, CommentsToSchemaTags::commentsToSchemaTags($fileTagged->comments));
            $summaries[] = $summary;
            $classes->addFileSummary($summary);
            $schemaTags->addProjectFile($summary);
            $fileHandlers = CommentsToHandlers::commentsToHandlers($fileTagged->comments);
            array_push($handlerSchemas, ...$fileHandlers->schemas);
            array_push($handlerErrors, ...$fileHandlers->errors);
            $restTags->addRead(TagsToResources::commentsToResources($fileHandlers->protocolComments(RestProtocol::NAME), $tagBodyClasses));
            $graphqlTags->addRead(TagsToBlocks::commentsToBlocks($fileHandlers->protocolComments(GraphqlProtocol::NAME)));
            array_push($attributeErrors, ...SdkAttributes::fileToMissingUseErrors($read));
            array_push($attributeErrors, ...SdkAttributes::fileToRenamedErrors($read));
            array_push($attributeWarnings, ...SdkAttributes::fileToMisplacedWarnings($read));
        }
        if ($syntaxErrors !== []) {
            return new ReadResult(new Declarations(), $syntaxErrors, $projectFiles->warnings);
        }
        $evaluator = new ConstantExpressionToValue($classes);
        $schemaClasses = new SchemaClasses($evaluator, $schemaTags);
        $types = new TypeToSchemaNode($classes, $schemaClasses);
        $declaredTypes = new DeclaredTypeToSchemaNode($types);
        $declaredFields = new FieldsToProperties($declaredTypes);
        $schemas = ClassesToSchemas::filesToSchemas($summaries, $classes, $schemaClasses, $schemaTags, $evaluator, new FieldToSchemaNode($types, $declaredTypes), $declaredFields);
        [$functionSchemas, $functionErrors] = (new FunctionsToSchemas($evaluator, $declaredFields))->filesToSchemas($summaries);
        $rest = (new HandlersToResources($evaluator, $types))->filesToResources($summaries);
        $rest->addRead($restTags);
        $graphql = (new AttributesToBlocks($evaluator, $types, $declaredTypes))->filesToBlocks($summaries);
        $graphql->addRead($graphqlTags);
        $warnings = [...$projectFiles->warnings, ...$tagWarnings, ...$schemaTags->warnings, ...$schemas->warnings, ...$attributeWarnings];
        $declarations = new Declarations(
            [],
            [...$schemas->declarations->schemas, ...$functionSchemas, ...$rest->derived, ...$graphql->derived, ...$handlerSchemas, ...$schemaClasses->enumSchemas()],
        );
        $declarations->addBlocks(RestProtocol::NAME, $rest->blocks);
        $declarations->addBlocks(GraphqlProtocol::NAME, $graphql->blocks);
        [$classSchemas, $bodyErrors] = $tagBodyClasses->bodiesToErrors($declarations->schemas, $classes, $schemaClasses);
        array_push($declarations->schemas, ...$classSchemas);
        $errors = [...$attributeErrors, ...$tagErrors, ...$schemaTags->errors, ...$schemas->errors, ...$functionErrors, ...$handlerErrors, ...$rest->errors, ...$graphql->errors, ...$bodyErrors];

        return new ReadResult($declarations, $errors, $warnings);
    }
}
