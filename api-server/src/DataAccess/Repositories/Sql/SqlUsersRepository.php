<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\Sql;

    use App\DataAccess\IUsersRepository;
    use App\DataAccess\Mapper\IUserMapper;
    use App\DataAccess\Mapper\Sql\SqlUserMapper;
    use App\Dal\Helpers\Role;
    use App\Dal\UserData;
    use App\Dto\UserDto;
    use PDO;
    use RuntimeException;

    class SqlUsersRepository implements IUsersRepository
    {
        private const SELECT = 'SELECT id, email, password_hash, active, activation_token, role FROM users';

        public function __construct(
            private readonly PDO $pdo,
            private readonly IUserMapper $mapper = new SqlUserMapper(),
        ) {}

        public function getAll(): array
        {
            return array_map($this->mapper->fromRow(...), $this->pdo->query(self::SELECT . ' ORDER BY id')->fetchAll());
        }

        public function getById(int $id): ?UserData
        {
            $statement = $this->pdo->prepare(self::SELECT . ' WHERE id = :id');
            $statement->execute(['id' => $id]);
            $row = $statement->fetch();

            return $row === false ? null : $this->mapper->fromRow($row);
        }

        public function getByEmail(string $email): ?UserData
        {
            $statement = $this->pdo->prepare(self::SELECT . ' WHERE email = :email');
            $statement->execute(['email' => $email]);
            $row = $statement->fetch();

            return $row === false ? null : $this->mapper->fromRow($row);
        }

        public function post(UserDto $user): UserData
        {
            $row = $this->mapper->toRow(new UserData(0, (string) $user->email, (string) $user->passwordHash, false, (string) $user->activationToken, Role::USER->value));
            $statement = $this->pdo->prepare(
                'INSERT INTO users (email, password_hash, active, activation_token, role)
                             VALUES (:email, :password_hash, :active, :activation_token, :role)',
            );
            $statement->execute([
                'email' => $row['email'],
                'password_hash' => $row['password_hash'],
                'active' => $row['active'],
                'activation_token' => $row['activation_token'],
                'role' => $row['role'],
            ]);

            return $this->getById((int) $this->pdo->lastInsertId())
                ?? throw new RuntimeException('Inserted user is missing');
        }

        public function put(UserDto $user): ?UserData
        {
            $current = $this->getById((int) $user->id);
            if ($current === null) {
                return null;
            }

            $updated = new UserData(
                $current->id,
                $user->email ?? $current->email,
                $user->passwordHash ?? $current->passwordHash,
                $current->active,
                $current->activationToken,
                $current->role,
            );
            $row = $this->mapper->toRow($updated);
            $statement = $this->pdo->prepare(
                'UPDATE users SET email = :email, password_hash = :password_hash WHERE id = :id',
            );
            $statement->execute([
                'email' => $row['email'],
                'password_hash' => $row['password_hash'],
                'id' => $row['id'],
            ]);

            return $updated;
        }

        public function prepareActivation(UserDto $user): ?UserData
        {
            $current = $this->getById((int) $user->id);
            if ($current === null) {
                return null;
            }

            $updated = new UserData($current->id, $current->email, $current->passwordHash, false, (string) $user->activationToken, $current->role);
            $row = $this->mapper->toRow($updated);
            $statement = $this->pdo->prepare(
                'UPDATE users SET active = :active, activation_token = :activation_token WHERE id = :id',
            );
            $statement->execute([
                'active' => $row['active'],
                'activation_token' => $row['activation_token'],
                'id' => $row['id'],
            ]);

            return $updated;
        }

        public function activate(string $token): ?UserData
        {
            $statement = $this->pdo->prepare(self::SELECT . ' WHERE activation_token = :token');
            $statement->execute(['token' => $token]);
            $row = $statement->fetch();
            if ($row === false) {
                return null;
            }

            $current = $this->mapper->fromRow($row);
            $updated = new UserData($current->id, $current->email, $current->passwordHash, true, null, $current->role);
            $stored = $this->mapper->toRow($updated);
            $update = $this->pdo->prepare(
                'UPDATE users SET active = :active, activation_token = :activation_token WHERE id = :id',
            );
            $update->execute([
                'active' => $stored['active'],
                'activation_token' => $stored['activation_token'],
                'id' => $stored['id'],
            ]);

            return $updated;
        }

        public function removeById(int $id): bool
        {
            $statement = $this->pdo->prepare('DELETE FROM users WHERE id = :id');
            $statement->execute(['id' => $id]);

            return $statement->rowCount() > 0;
        }
    }
