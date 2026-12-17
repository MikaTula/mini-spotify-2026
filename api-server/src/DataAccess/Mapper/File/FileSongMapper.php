<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper\File;

    use App\DataAccess\Mapper\ISongMapper;
    use App\Dal\SongData;

    class FileSongMapper implements ISongMapper
    {
        public function fromRow(array $row): SongData
        {
            $albumId = $row['albumId'] ?? null;

            return new SongData(
                (int) $row['id'],
                (string) $row['name'],
                $albumId === null ? null : (int) $albumId,
                (int) $row['ownerId'],
                array_map(intval(...), $row['singerIds'] ?? []),
            );
        }

        public function toRow(SongData $song): array
        {
            return $song->toArray();
        }
    }
