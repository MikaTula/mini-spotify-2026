<?php

    declare(strict_types=1);

    namespace App\DataAccess;

    interface IUsersRepository
    {
        public function getAll(): array;

        public function getById(int $id): ?array;

        public function getByEmail(string $email): ?array;

        public function post(string $email, string $passwordHash, string $activationToken): array;

        public function put(int $id, ?string $email, ?string $passwordHash): ?array;

        public function prepareActivation(int $id, string $token): ?array;

        public function activate(string $token): ?array;

        public function removeById(int $id): bool;
    }
