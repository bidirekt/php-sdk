<?php

/**
 * @bidirekt graphql consumes petstore_api query pet
 * @bidirekt returns Pet
 * @bidirekt schema Pet
 * @bidirekt graphql field bornAt scalar=DateTime
 * @bidirekt graphql field visits type=array items=string scalar=DateTime
 * @bidirekt graphql field soldAt scalar=DateTime optional=true nullable=true
 */
function pet(): void
{
}
