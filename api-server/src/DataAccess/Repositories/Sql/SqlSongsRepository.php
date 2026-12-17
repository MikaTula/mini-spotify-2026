<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\Sql;

    use App\Dto\SongDto;
    use App\DataAccess\ISongsRepository;
    use App\DataAccess\Mapper\ISongMapper;
    use App\DataAccess\Mapper\Sql\SqlSongMapper;
    use App\Dal\SongData;
    use App\Utils\DataUtils;
    use PDO;
    use PDOStatement;
    use RuntimeException;
    use Throwable;

    class SqlSongsRepository implements ISongsRepository
    {
        private const SELECT = 'SELECT id, name, album_id, owner_id FROM songs';

        public function __construct(
            private readonly PDO $pdo,
            private readonly ISongMapper $mapper = new SqlSongMapper(),
        ) {}

        public function getAll(): array
        {
            $rows = $this->pdo->query(self::SELECT . ' ORDER BY id')->fetchAll();

            return array_map($this->mapper->fromRow(...), $this->withSingers($rows));
        }

        public function getById(int $songId): ?SongData
        {
            $statement = $this->pdo->prepare(self::SELECT . ' WHERE id = :id');
            $statement->execute(['id' => $songId]);
            $row = $statement->fetch();
            if ($row === false) {
                return null;
            }

            $row['singer_ids'] = $this->singerIds($songId);

            return $this->mapper->fromRow($row);
        }

        public function removeById(int $songId): bool
        {
            return $this->transaction(function () use ($songId): bool {
                $this->deleteLinks($songId);
                $statement = $this->pdo->prepare('DELETE FROM songs WHERE id = :id');
                $statement->execute(['id' => $songId]);

                return $statement->rowCount() > 0;
            });
        }

        public function put(SongDto $song): ?SongData
        {
            $current = $this->getById($song->id);
            if ($current === null) {
                return null;
            }

            $updated = new SongData(
                $current->id,
                $song->name ?? $current->name,
                $this->albumId($song->albumId, $current->albumId),
                $current->ownerId,
                DataUtils::uniqueIds($song->singerIds ?? $current->singerIds),
            );
            $this->transaction(function () use ($song, $updated): void {
                $statement = $this->pdo->prepare(
                    'UPDATE songs SET name = :name, album_id = :album_id, owner_id = :owner_id WHERE id = :id',
                );
                $this->bindSong($statement, $this->mapper->toRow($updated), true);
                if ($song->singerIds !== null) {
                    $this->replaceSingers($updated->id, $updated->singerIds);
                }
            });

            return $updated;
        }

        public function post(SongDto $song): SongData
        {
            $created = new SongData(
                0,
                (string) $song->name,
                $this->albumId($song->albumId, null),
                (int) $song->ownerId,
                DataUtils::uniqueIds($song->singerIds ?? []),
            );
            $id = $this->transaction(function () use ($created): int {
                $statement = $this->pdo->prepare(
                    'INSERT INTO songs (name, album_id, owner_id) VALUES (:name, :album_id, :owner_id)',
                );
                $this->bindSong($statement, $this->mapper->toRow($created), false);
                $id = (int) $this->pdo->lastInsertId();
                $this->replaceSingers($id, $created->singerIds);

                return $id;
            });

            return $this->getById($id) ?? throw new RuntimeException('Inserted song is missing');
        }

        public function detachAlbum(int $albumId): void
        {
            $statement = $this->pdo->prepare('UPDATE songs SET album_id = NULL WHERE album_id = :album_id');
            $statement->execute(['album_id' => $albumId]);
        }

        /** @param array<int, array<string, mixed>> $rows */
        private function withSingers(array $rows): array
        {
            // shortcut: no position column, singer ids come back ordered by id
            $links = $this->pdo->query(
                "SELECT entity_id, singer_id FROM singer_links WHERE type = 'song' ORDER BY singer_id",
            )->fetchAll();
            $bySong = [];
            foreach ($links as $link) {
                $bySong[(int) $link['entity_id']][] = (int) $link['singer_id'];
            }
            foreach ($rows as $index => $row) {
                $rows[$index]['singer_ids'] = $bySong[(int) $row['id']] ?? [];
            }

            return $rows;
        }

        /** @return int[] */
        private function singerIds(int $songId): array
        {
            $statement = $this->pdo->prepare(
                "SELECT singer_id FROM singer_links WHERE type = 'song' AND entity_id = :id ORDER BY singer_id",
            );
            $statement->execute(['id' => $songId]);

            return array_map(intval(...), $statement->fetchAll(PDO::FETCH_COLUMN));
        }

        /** @param int[] $singerIds */
        private function replaceSingers(int $songId, array $singerIds): void
        {
            $this->deleteLinks($songId);
            $insert = $this->pdo->prepare(
                "INSERT INTO singer_links (type, entity_id, singer_id) VALUES ('song', :entity_id, :singer_id)",
            );
            foreach ($singerIds as $singerId) {
                $insert->execute(['entity_id' => $songId, 'singer_id' => $singerId]);
            }
        }

        private function deleteLinks(int $songId): void
        {
            $delete = $this->pdo->prepare(
                "DELETE FROM singer_links WHERE type = 'song' AND entity_id = :id",
            );
            $delete->execute(['id' => $songId]);
        }

        private function bindSong(PDOStatement $statement, array $row, bool $withId): void
        {
            $statement->bindValue(':name', $row['name']);
            $statement->bindValue(
                ':album_id',
                $row['album_id'],
                $row['album_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT,
            );
            $statement->bindValue(':owner_id', $row['owner_id'], PDO::PARAM_INT);
            if ($withId) {
                $statement->bindValue(':id', $row['id'], PDO::PARAM_INT);
            }
            $statement->execute();
        }

        private function albumId(?int $requested, ?int $stored): ?int
        {
            if ($requested === null) {
                return $stored;
            }

            return $requested === 0 ? null : $requested;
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
