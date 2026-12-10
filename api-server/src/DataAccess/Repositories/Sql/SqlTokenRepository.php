<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\Sql;

    use App\DataAccess\ITokenRepository;
    use App\DataAccess\Mapper\ITokenMapper;
    use App\DataAccess\Mapper\Sql\SqlTokenMapper;
    use App\Dal\TokenData;
    use PDO;

    class SqlTokenRepository implements ITokenRepository
    {
        public function __construct(
            private readonly PDO $pdo,
            private readonly ITokenMapper $mapper = new SqlTokenMapper(),
        ) {}

        public function post(TokenData $token): TokenData
        {
            $created = new TokenData(bin2hex(random_bytes(16)), $token->userId);
            $row = $this->mapper->toRow($created);
            $statement = $this->pdo->prepare('INSERT INTO tokens (jti, user_id) VALUES (:jti, :user_id)');
            $statement->execute($row);

            return $created;
        }

        public function getByJti(string $jti): ?TokenData
        {
            $statement = $this->pdo->prepare('SELECT jti, user_id FROM tokens WHERE jti = :jti');
            $statement->execute(['jti' => $jti]);
            $row = $statement->fetch();

            return $row === false ? null : $this->mapper->fromRow($row);
        }

        public function removeByJti(string $jti): bool
        {
            $statement = $this->pdo->prepare('DELETE FROM tokens WHERE jti = :jti');
            $statement->execute(['jti' => $jti]);

            return $statement->rowCount() > 0;
        }

        public function removeByUserId(int $userId): void
        {
            $statement = $this->pdo->prepare('DELETE FROM tokens WHERE user_id = :userId');
            $statement->execute(['userId' => $userId]);
        }

        public function removeByUserIdExcept(int $userId, string $jti): void
        {
            $statement = $this->pdo->prepare('DELETE FROM tokens WHERE user_id = :userId AND jti <> :jti');
            $statement->execute(['userId' => $userId, 'jti' => $jti]);
        }

        public function removeAll(): void
        {
            $this->pdo->exec('DELETE FROM tokens');
        }
    }
