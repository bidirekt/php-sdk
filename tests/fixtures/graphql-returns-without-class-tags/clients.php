<?php

/**
 * @bidirekt graphql consumes petstore_api mutation deletePet
 * @bidirekt returns boolean
 */
function deletePet(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query tags
 * @bidirekt returns string[]
 */
function tags(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query now
 * @bidirekt returns scalar:DateTime
 */
function now(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query status
 * @bidirekt returns enum:AVAILABLE|SOLD as Status
 */
function status(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query petCount
 * @bidirekt returns integer?
 */
function petCount(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query visits
 * @bidirekt returns scalar:DateTime?[]
 */
function visits(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query closedAt
 * @bidirekt returns scalar:DateTime? as InstantOrNull
 */
function closedAt(): void
{
}
