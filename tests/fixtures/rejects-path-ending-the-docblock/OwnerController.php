<?php

final class OwnerController
{
    /**
     * @bidirekt rest provides GET /owners/*
     * @bidirekt response 200
     */
    public function find(): void {}

    /**
     * Lists the pets of an owner.
     *
     * @bidirekt rest provides GET /owners/*/pets
     * @bidirekt response 200
     */
    public function pets(): void {}
}
