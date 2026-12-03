<?php

    declare(strict_types=1);

    namespace App\Api\Models;

    class UserModel
    {
        public ?int $id = null;

        public ?string $email = null;

        public ?string $password = null;

        public static function forResponse(array $user): array
        {
            return [
                'id' => $user['id'],
                'email' => $user['email'],
                'active' => (bool) $user['active'],
            ];
        }
    }
