<?php

use Bidirekt\PhpSdk\BidirektField;
use Bidirekt\PhpSdk\BidirektGraphqlConsumer;
use Bidirekt\PhpSdk\BidirektGraphqlField;
use Bidirekt\PhpSdk\BidirektSchema;

#[BidirektSchema(graphqlType: 'Status')]
enum Status: string
{
    case Available = 'AVAILABLE';
    case Sold = 'SOLD';
}

#[BidirektSchema]
final class PetArgs
{
    #[BidirektGraphqlField(scalar: 'ID')]
    public string $id;
}

#[BidirektSchema(graphqlType: 'Pet')]
final class PetWithStatus
{
    #[BidirektField]
    public Status $status;
}

#[BidirektSchema(graphqlType: 'Pet')]
final class PetWithNickname
{
    #[BidirektField]
    public ?string $nickname;
}

final class StatusClient
{
    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'pet', arguments: PetArgs::class, returns: ['nullable' => PetWithStatus::class])]
    public function pet(): void {}
}

final class NicknameClient
{
    #[BidirektGraphqlConsumer(provider: 'petstore_api', query: 'pet', arguments: PetArgs::class, returns: ['nullable' => PetWithNickname::class])]
    public function pet(): void {}
}
