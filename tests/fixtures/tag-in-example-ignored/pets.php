<?php

/**
 * Lists the pets.
 * @bidirekt rest provides GET /pets
 * @bidirekt response 200
 * @example
 * @bidirekt rest provides GET /example
 * @bidirekt response 201
 * @Bidirekt rest provides GET /typo
 * @return void
 */
function listPets(): void {}

/**
 * Documents how to tag a handler.
 * @example
 * ```php
 * /** @bidirekt rest provides GET /owners *\/
 * ```
 * @example
 * @bidirekt rest provides GET /owners
 */
function documented(): void {}
