<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper;

    use App\Dal\UserData;

    interface IUserMapper
    {
        public function fromRow(array $row): UserData;

        public function toRow(UserData $user): array;
    }
