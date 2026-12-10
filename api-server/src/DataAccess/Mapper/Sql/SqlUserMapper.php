<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper\Sql;

    use App\DataAccess\Mapper\IUserMapper;
    use App\Dal\UserData;
    use App\Dal\Helpers\Role;

    class SqlUserMapper implements IUserMapper
    {
        public function fromRow(array $row): UserData
        {
            $role = $row['role'] ?? null;

            return new UserData(
                (int) $row['id'],
                (string) $row['email'],
                (string) $row['password_hash'],
                (bool) $row['active'],
                $row['activation_token'] !== null ? (string) $row['activation_token'] : null,
                is_string($role) && $role !== '' ? $role : Role::USER->value,
            );
        }

        public function toRow(UserData $user): array
        {
            return [
                'id' => $user->id,
                'email' => $user->email,
                'password_hash' => $user->passwordHash,
                'active' => $user->active ? 1 : 0,
                'activation_token' => $user->activationToken,
                'role' => $user->role,
            ];
        }
    }
