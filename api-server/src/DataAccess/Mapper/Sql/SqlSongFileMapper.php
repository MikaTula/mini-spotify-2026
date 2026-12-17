<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper\Sql;

    use App\DataAccess\Mapper\ISongFileMapper;
    use App\Dal\SongFileData;

    class SqlSongFileMapper implements ISongFileMapper
    {
        public function fromRow(array $row): SongFileData
        {
            return new SongFileData(
                (int) $row['song_id'],
                (string) $row['name'],
                (int) $row['size'],
                (string) $row['created_at'],
                (string) $row['path'],
            );
        }

        public function toRow(SongFileData $file): array
        {
            return [
                'song_id' => $file->songId,
                'name' => $file->name,
                'size' => $file->size,
                'created_at' => $file->createdAt,
                'path' => $file->path,
            ];
        }
    }
