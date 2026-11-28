<?php

namespace App;

final class PetController
{
    #[BidirektRestProvider(method: 'GET', path: '/pets', responses: [200 => Pet::class])]
    public function list(): void {}

    #[BidirektRestConsumer(provider: 'owners', method: 'GET', path: '/owners/*', responses: [200 => Owner::class])]
    public function owner(): void {}
}
