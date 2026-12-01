<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektGraphqlConsumer;
use Bidirekt\PhpSdk\BidirektGraphqlField;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema(graphqlType: 'PetStatus')]
enum Status: string
{
    case Available = 'AVAILABLE';
    case Sold = 'SOLD';
}

#[BidirektSchema(graphqlType: 'PetFilter')]
final class Filter
{
    #[BidirektGraphqlField(scalar: 'ID')]
    public string $id;

    #[BidirektField]
    public Status $status;
}

#[BidirektSchema]
final class PetArgs
{
    #[BidirektField]
    public Filter $filter;
}

#[BidirektSchema(graphqlType: 'Pet')]
final class Pet
{
    #[BidirektGraphqlField(scalar: 'String')]
    public string $name;
}

final class PetstoreClient
{
    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'pet', arguments: PetArgs::class, returns: Pet::class)]
    public function pet(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'petCount', returns: ['scalar' => 'Int'])]
    public function petCount(): void {}

    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'petId', returns: ['nullable' => ['scalar' => 'ID'], 'name' => 'PetIdOrNull'])]
    public function petId(): void {}

    #[BidirektSchema(name: 'Adoption', graphqlType: 'Adoption', fields: [new BidirektField('petId', type: 'string')])]
    #[BidirektGraphqlConsumer(provider: 'petstore_api', mutation: 'adoptPet', returns: 'Adoption')]
    public function adopt(): void {}
}
