<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper\Sql;

    use App\DataAccess\Mapper\IAlbumMapper;
    use App\Dal\AlbumData;

    class SqlAlbumMapper implements IAlbumMapper
    {
        public function fromRow(array $row): AlbumData
        {
            return new AlbumData(
                (int) $row['id'],
                (string) $row['name'],
                (int) $row['artist_id'],
                (int) $row['year'],
                (int) $row['owner_id'],
            );
        }

        public function toRow(AlbumData $album): array
        {
            return [
                'id' => $album->id,
                'name' => $album->name,
                'artist_id' => $album->artistId,
                'year' => $album->year,
                'owner_id' => $album->ownerId,
            ];
        }
    }
