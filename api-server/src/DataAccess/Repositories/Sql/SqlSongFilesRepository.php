<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\Sql;

    use App\DataAccess\ISongFilesRepository;
    use App\DataAccess\Mapper\ISongFileMapper;
    use App\DataAccess\Mapper\Sql\SqlSongFileMapper;
    use App\Dal\SongFileData;
    use PDO;

    class SqlSongFilesRepository implements ISongFilesRepository
    {
        private const SELECT = 'SELECT song_id, name, size, created_at, path FROM song_files';

        public function __construct(
            private readonly PDO $pdo,
            private readonly ISongFileMapper $mapper = new SqlSongFileMapper(),
        ) {}

        public function getBySongId(int $songId): ?SongFileData
        {
            $statement = $this->pdo->prepare(self::SELECT . ' WHERE song_id = :song_id');
            $statement->execute(['song_id' => $songId]);
            $row = $statement->fetch();

            return $row === false ? null : $this->mapper->fromRow($row);
        }

        public function save(SongFileData $file): SongFileData
        {
            $row = $this->mapper->toRow($file);
            $statement = $this->pdo->prepare(
                'INSERT INTO song_files (song_id, name, size, created_at, path)
                     VALUES (:song_id, :name, :size, :created_at, :path) AS new
                     ON DUPLICATE KEY UPDATE
                        name = new.name, size = new.size, created_at = new.created_at, path = new.path',
            );
            $statement->execute($row);

            return $file;
        }

        public function removeBySongId(int $songId): bool
        {
            $statement = $this->pdo->prepare('DELETE FROM song_files WHERE song_id = :song_id');
            $statement->execute(['song_id' => $songId]);

            return $statement->rowCount() > 0;
        }
    }
