<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\Sql;

    use App\Dto\AlbumDto;
    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\Mapper\IAlbumMapper;
    use App\DataAccess\Mapper\Sql\SqlAlbumMapper;
    use App\Dal\AlbumData;
    use PDO;
    use RuntimeException;

    class SqlAlbumsRepository implements IAlbumsRepository
    {
        private const SELECT = 'SELECT id, name, artist_id, year, owner_id FROM albums';

        public function __construct(
            private readonly PDO $pdo,
            private readonly IAlbumMapper $mapper = new SqlAlbumMapper(),
        ) {}

        public function getAll(): array
        {
            return array_map($this->mapper->fromRow(...), $this->pdo->query(self::SELECT . ' ORDER BY id')->fetchAll());
        }

        public function getById(int $albumId): ?AlbumData
        {
            $statement = $this->pdo->prepare(self::SELECT . ' WHERE id = :id');
            $statement->execute(['id' => $albumId]);
            $row = $statement->fetch();

            return $row === false ? null : $this->mapper->fromRow($row);
        }

        public function removeById(int $albumId): bool
        {
            $statement = $this->pdo->prepare('DELETE FROM albums WHERE id = :id');
            $statement->execute(['id' => $albumId]);

            return $statement->rowCount() > 0;
        }

        public function put(AlbumDto $album): ?AlbumData
        {
            $current = $this->getById($album->id);
            if ($current === null) {
                return null;
            }

            $updated = new AlbumData(
                $current->id,
                $album->name ?? $current->name,
                $album->artistId ?? $current->artistId,
                $album->year ?? $current->year,
                $current->ownerId,
            );
            $row = $this->mapper->toRow($updated);
            $statement = $this->pdo->prepare(
                'UPDATE albums SET name = :name, artist_id = :artist_id, year = :year, owner_id = :owner_id WHERE id = :id',
            );
            $statement->execute($row);

            return $updated;
        }

        public function post(AlbumDto $album): AlbumData
        {
            $row = $this->mapper->toRow(new AlbumData(
                0,
                (string) $album->name,
                (int) $album->artistId,
                (int) $album->year,
                (int) $album->ownerId,
            ));
            $statement = $this->pdo->prepare(
                'INSERT INTO albums (name, artist_id, year, owner_id) VALUES (:name, :artist_id, :year, :owner_id)',
            );
            $statement->execute([
                'name' => $row['name'],
                'artist_id' => $row['artist_id'],
                'year' => $row['year'],
                'owner_id' => $row['owner_id'],
            ]);

            return $this->getById((int) $this->pdo->lastInsertId())
                ?? throw new RuntimeException('Inserted album is missing');
        }
    }
