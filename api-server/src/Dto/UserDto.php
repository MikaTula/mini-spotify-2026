<?php

    declare(strict_types=1);

    namespace App\Dto;

    class UserDto
    {
        public ?int $id = null;

        public ?string $email = null;

        public ?string $password = null;

        public ?string $passwordHash = null;

        public ?string $activationToken = null;
    }
