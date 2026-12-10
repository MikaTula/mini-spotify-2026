<?php

    declare(strict_types=1);

    namespace App\DataAccess;

    use App\Dal\TokenData;

    interface ITokenRepository
    {
        public function post(TokenData $token): TokenData;

        public function getByJti(string $jti): ?TokenData;

        public function removeByJti(string $jti): bool;

        public function removeByUserId(int $userId): void;

        public function removeByUserIdExcept(int $userId, string $jti): void;

        public function removeAll(): void;
    }
