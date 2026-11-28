<?php

/**
 * @bidirekt graphql consumes petstore_api query search
 * @bidirekt returns union={Pet: Pet, Owner: Owner}[] as SearchResult
 */
function search(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query featured
 * @bidirekt returns union={Pet: Pet, Owner: Owner} as SearchResult
 */
function featured(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query lookup
 * @bidirekt returns union={Pet: Pet, Owner: Owner}? as SearchResult
 */
function lookup(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query recent
 * @bidirekt returns union={Pet: Pet, Owner: Owner}[]? as SearchResult
 */
function recent(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query history
 * @bidirekt returns union={Pet: Pet, Owner: Owner}?[] as SearchResult
 */
function history(): void
{
}
