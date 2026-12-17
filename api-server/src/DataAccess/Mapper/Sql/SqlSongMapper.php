<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper\Sql;

    use App\DataAccess\Mapper\ISongMapper;
    use App\Dal\SongData;

    class SqlSongMapper implements ISongMapper
    {
        public function fromRow(array $row): SongData
        {
            $albumId = $row['album_id'] ?? null;

            return new SongData(
                (int) $row['id'],
                (string) $row['name'],
                $albumId === null ? null : (int) $albumId,
                (int) $row['owner_id'],
                array_map(intval(...), $row['singer_ids'] ?? []),
            );
        }

        public function toRow(SongData $song): array
        {
            return [
                'id' => $song->id,
                'name' => $song->name,
                'album_id' => $song->albumId,
                'owner_id' => $song->ownerId,
            ];
        }
    }
