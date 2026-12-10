<?php

    declare(strict_types=1);

    namespace App\DataAccess;

    use App\Dal\UserData;
    use App\Dto\UserDto;

    interface IUsersRepository
    {
        /** @return UserData[] */
        public function getAll(): array;

        public function getById(int $id): ?UserData;

        public function getByEmail(string $email): ?UserData;

        public function post(UserDto $user): UserData;

        public function put(UserDto $user): ?UserData;

        public function prepareActivation(UserDto $user): ?UserData;

        public function activate(string $token): ?UserData;

        public function removeById(int $id): bool;
    }
