<?php

use Symfony\Component\Routing\Attribute\Route;

$app = new Router();
$app
    /** @bidirekt rest provides GET /pets */
    ->get('/pets', 'listPets');

$router = new Router();
$router
    ->route('/pets/{id}')
    /** @bidirekt rest provides GET /pets/* */
    ->get('/pets/{id}', 'findPet')
    /** @bidirekt rest provides DELETE /pets/* */
    ->delete('deletePet');

$router->get(/** @bidirekt rest provides GET /owners/* */ '/owners/{id}', 'findPet');

$routes = [
    /** @bidirekt rest provides GET /shelters */
    '/shelters' => 'listShelters',
];

final class PetsController
{
    #[Route('/toys/{id}')]
    /** @bidirekt rest provides GET /toys/* */
    public function findOne(): void {}

    /**
     * @bidirekt rest provides GET /toys
     * @bidirekt response 200
     */
    public function findAll(): void {}

    /** @bidirekt rest provides DELETE /toys/* */
}
