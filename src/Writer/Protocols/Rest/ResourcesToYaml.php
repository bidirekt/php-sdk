<?php

declare(strict_types=1);

namespace Bidirekt\PhpSdk\Writer\Protocols\Rest;

use Bidirekt\PhpSdk\Model\Protocols\Rest\RestResource;
use Bidirekt\PhpSdk\Model\Protocols\Rest\Response;
use Bidirekt\PhpSdk\Writer\ContractToYaml;
use Bidirekt\PhpSdk\Writer\YamlMap;

final class ResourcesToYaml
{
    /**
     * @param list<RestResource> $resources
     */
    public static function resourcesToYaml(array $resources): YamlMap
    {
        $byPath = [];
        foreach ($resources as $resource) {
            $byPath[$resource->path][] = $resource;
        }
        $endpoints = new YamlMap();
        foreach (ContractToYaml::sortedByKey($byPath) as [$path, $own]) {
            $byMethod = array_map(
                static fn(RestResource $resource): array => [strtolower($resource->method), $resource],
                $own,
            );
            usort($byMethod, static fn(array $a, array $b): int => strcmp($a[0], $b[0]));
            $methods = new YamlMap();
            foreach ($byMethod as [$method, $resource]) {
                $methods->add($method, self::resourceToYaml($resource));
            }
            $endpoints->add($path, $methods);
        }

        return $endpoints;
    }

    private static function resourceToYaml(RestResource $resource): YamlMap
    {
        $interaction = new YamlMap();
        if ($resource->request !== null) {
            $interaction->add('request', $resource->request->schema);
        }
        $byStatus = $resource->responses;
        usort($byStatus, static fn(Response $a, Response $b): int => $a->status <=> $b->status);
        $responses = new YamlMap();
        foreach ($byStatus as $response) {
            $responses->add($response->status, $response->body->schema);
        }
        $interaction->add('responses', $responses);

        return $interaction;
    }
}
