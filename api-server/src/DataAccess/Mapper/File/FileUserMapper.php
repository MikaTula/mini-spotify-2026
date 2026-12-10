<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper\File;

    use App\DataAccess\Mapper\IUserMapper;
    use App\Dal\UserData;
    use App\Dal\Helpers\Role;

    class FileUserMapper implements IUserMapper
    {
        public function fromRow(array $row): UserData
        {
            $role = $row['role'] ?? null;

            return new UserData(
                (int) $row['id'],
                (string) $row['email'],
                (string) $row['passwordHash'],
                (bool) $row['active'],
                $row['activationToken'] !== null ? (string) $row['activationToken'] : null,
                is_string($role) && $role !== '' ? $role : Role::USER->value,
            );
        }

        public function toRow(UserData $user): array
        {
            return [
                'id' => $user->id,
                'email' => $user->email,
                'passwordHash' => $user->passwordHash,
                'active' => $user->active,
                'activationToken' => $user->activationToken,
                'role' => $user->role,
            ];
        }
    }
