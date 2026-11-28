<?php

/**
 * @bidirekt graphql consumes petstore_api query featured
 * @bidirekt returns union={Pet: Pet, Owner: Owner}
 */
function featured(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query search
 * @bidirekt returns union={Pet: Pet, Owner: Owner}[]
 */
function search(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query lookup
 * @bidirekt returns union={Pet, Owner} as SearchResult
 */
function lookup(): void
{
}
