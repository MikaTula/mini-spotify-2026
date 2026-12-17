<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\Sql;

    use App\Dto\SingerDto;
    use App\DataAccess\ISingersRepository;
    use App\DataAccess\Mapper\ISingerMapper;
    use App\DataAccess\Mapper\Sql\SqlSingerMapper;
    use App\Dal\SingerData;
    use PDO;
    use RuntimeException;

    class SqlSingersRepository implements ISingersRepository
    {
        private const SELECT = 'SELECT id, name FROM singers';

        public function __construct(
            private readonly PDO $pdo,
            private readonly ISingerMapper $mapper = new SqlSingerMapper(),
        ) {}

        public function getAll(): array
        {
            return array_map($this->mapper->fromRow(...), $this->pdo->query(self::SELECT . ' ORDER BY id')->fetchAll());
        }

        public function getById(int $singerId): ?SingerData
        {
            $statement = $this->pdo->prepare(self::SELECT . ' WHERE id = :id');
            $statement->execute(['id' => $singerId]);
            $row = $statement->fetch();

            return $row === false ? null : $this->mapper->fromRow($row);
        }

        public function removeById(int $singerId): bool
        {
            $statement = $this->pdo->prepare('DELETE FROM singers WHERE id = :id');
            $statement->execute(['id' => $singerId]);

            return $statement->rowCount() > 0;
        }

        public function put(SingerDto $singer): ?SingerData
        {
            $current = $this->getById($singer->id);
            if ($current === null) {
                return null;
            }

            $updated = new SingerData(
                $current->id,
                $singer->name ?? $current->name,
            );
            $statement = $this->pdo->prepare('UPDATE singers SET name = :name WHERE id = :id');
            $statement->execute($this->mapper->toRow($updated));

            return $updated;
        }

        public function post(SingerDto $singer): SingerData
        {
            $statement = $this->pdo->prepare('INSERT INTO singers (name) VALUES (:name)');
            $statement->execute(['name' => (string) $singer->name]);

            return $this->getById((int) $this->pdo->lastInsertId())
                ?? throw new RuntimeException('Inserted singer is missing');
        }
    }
