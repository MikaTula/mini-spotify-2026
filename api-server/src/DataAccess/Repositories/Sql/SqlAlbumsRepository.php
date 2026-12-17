<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\Sql;

    use App\Dto\AlbumDto;
    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\Mapper\IAlbumMapper;
    use App\DataAccess\Mapper\Sql\SqlAlbumMapper;
    use App\Dal\AlbumData;
    use App\Utils\DataUtils;
    use PDO;
    use RuntimeException;
    use Throwable;

    class SqlAlbumsRepository implements IAlbumsRepository
    {
        private const SELECT = 'SELECT id, name, year, owner_id FROM albums';

        public function __construct(
            private readonly PDO $pdo,
            private readonly IAlbumMapper $mapper = new SqlAlbumMapper(),
        ) {}

        public function getAll(): array
        {
            $rows = $this->pdo->query(self::SELECT . ' ORDER BY id')->fetchAll();

            return array_map($this->mapper->fromRow(...), $this->withSingers($rows));
        }

        public function getById(int $albumId): ?AlbumData
        {
            $statement = $this->pdo->prepare(self::SELECT . ' WHERE id = :id');
            $statement->execute(['id' => $albumId]);
            $row = $statement->fetch();
            if ($row === false) {
                return null;
            }

            $row['singer_ids'] = $this->singerIds($albumId);

            return $this->mapper->fromRow($row);
        }

        public function removeById(int $albumId): bool
        {
            return $this->transaction(function () use ($albumId): bool {
                $this->deleteLinks($albumId);
                $statement = $this->pdo->prepare('DELETE FROM albums WHERE id = :id');
                $statement->execute(['id' => $albumId]);

                return $statement->rowCount() > 0;
            });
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
                $album->year ?? $current->year,
                $current->ownerId,
                DataUtils::uniqueIds($album->singerIds ?? $current->singerIds),
            );
            $this->transaction(function () use ($album, $updated): void {
                $statement = $this->pdo->prepare(
                    'UPDATE albums SET name = :name, year = :year, owner_id = :owner_id WHERE id = :id',
                );
                $statement->execute($this->mapper->toRow($updated));
                if ($album->singerIds !== null) {
                    $this->replaceSingers($updated->id, $updated->singerIds);
                }
            });

            return $updated;
        }

        public function post(AlbumDto $album): AlbumData
        {
            $created = new AlbumData(
                0,
                (string) $album->name,
                (int) $album->year,
                (int) $album->ownerId,
                DataUtils::uniqueIds($album->singerIds ?? []),
            );
            $id = $this->transaction(function () use ($created): int {
                $row = $this->mapper->toRow($created);
                $statement = $this->pdo->prepare(
                    'INSERT INTO albums (name, year, owner_id) VALUES (:name, :year, :owner_id)',
                );
                $statement->execute([
                    'name' => $row['name'],
                    'year' => $row['year'],
                    'owner_id' => $row['owner_id'],
                ]);
                $id = (int) $this->pdo->lastInsertId();
                $this->replaceSingers($id, $created->singerIds);

                return $id;
            });

            return $this->getById($id) ?? throw new RuntimeException('Inserted album is missing');
        }

        /** @param array<int, array<string, mixed>> $rows */
        private function withSingers(array $rows): array
        {
            // shortcut: no position column, singer ids come back ordered by id
            $links = $this->pdo->query(
                "SELECT entity_id, singer_id FROM singer_links WHERE type = 'album' ORDER BY singer_id",
            )->fetchAll();
            $byAlbum = [];
            foreach ($links as $link) {
                $byAlbum[(int) $link['entity_id']][] = (int) $link['singer_id'];
            }
            foreach ($rows as $index => $row) {
                $rows[$index]['singer_ids'] = $byAlbum[(int) $row['id']] ?? [];
            }

            return $rows;
        }

        /** @return int[] */
        private function singerIds(int $albumId): array
        {
            $statement = $this->pdo->prepare(
                "SELECT singer_id FROM singer_links WHERE type = 'album' AND entity_id = :id ORDER BY singer_id",
            );
            $statement->execute(['id' => $albumId]);

            return array_map(intval(...), $statement->fetchAll(PDO::FETCH_COLUMN));
        }

        /** @param int[] $singerIds */
        private function replaceSingers(int $albumId, array $singerIds): void
        {
            $this->deleteLinks($albumId);
            $insert = $this->pdo->prepare(
                "INSERT INTO singer_links (type, entity_id, singer_id) VALUES ('album', :entity_id, :singer_id)",
            );
            foreach ($singerIds as $singerId) {
                $insert->execute(['entity_id' => $albumId, 'singer_id' => $singerId]);
            }
        }

        private function deleteLinks(int $albumId): void
        {
            $delete = $this->pdo->prepare(
                "DELETE FROM singer_links WHERE type = 'album' AND entity_id = :id",
            );
            $delete->execute(['id' => $albumId]);
        }

        private function transaction(callable $action): mixed
        {
            $this->pdo->beginTransaction();
            try {
                $result = $action();
                $this->pdo->commit();

                return $result;
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                throw $e;
            }
        }
    }
