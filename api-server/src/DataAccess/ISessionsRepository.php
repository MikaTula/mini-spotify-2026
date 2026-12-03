<?php

    declare(strict_types=1);

    namespace App\DataAccess;

    interface ISessionsRepository
    {
        /** @return array{token: string, userId: int} */
        public function post(int $userId): array;

        public function getByToken(string $token): ?array;

        public function removeByToken(string $token): bool;

        public function removeByUserId(int $userId): void;
    }
