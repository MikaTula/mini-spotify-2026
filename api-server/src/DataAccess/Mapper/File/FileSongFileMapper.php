<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper\File;

    use App\DataAccess\Mapper\ISongFileMapper;
    use App\Dal\SongFileData;

    class FileSongFileMapper implements ISongFileMapper
    {
        public function fromRow(array $row): SongFileData
        {
            return new SongFileData(
                (int) $row['songId'],
                (string) $row['name'],
                (int) $row['size'],
                (string) $row['createdAt'],
                (string) $row['path'],
            );
        }

        public function toRow(SongFileData $file): array
        {
            return [
                'songId' => $file->songId,
                'name' => $file->name,
                'size' => $file->size,
                'createdAt' => $file->createdAt,
                'path' => $file->path,
            ];
        }
    }
