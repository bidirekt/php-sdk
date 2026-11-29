<?php

enum SearchHitTypename: string
{
    case Pet = 'Pet';
    case Toy = 'Toy';
}

/** @bidirekt schema */
final class SearchHit
{
    /** @bidirekt field */
    public SearchHitTypename $__typename;
}

/**
 * @bidirekt graphql consumes petstore_api query search
 * @bidirekt returns SearchHit[]
 */
function search(): void
{
}
