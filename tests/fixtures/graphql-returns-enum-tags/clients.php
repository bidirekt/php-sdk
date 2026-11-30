<?php

/**
 * @bidirekt graphql consumes petstore_api query status
 * @bidirekt returns enum:AVAILABLE|SOLD? as Status
 */
function status(): void
{
}

/**
 * @bidirekt graphql consumes petstore_api query statuses
 * @bidirekt returns enum:AVAILABLE|SOLD[] as Status
 */
function statuses(): void
{
}
