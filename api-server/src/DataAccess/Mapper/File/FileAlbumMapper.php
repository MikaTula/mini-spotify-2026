<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper\File;

    use App\DataAccess\Mapper\IAlbumMapper;
    use App\Dal\AlbumData;

    class FileAlbumMapper implements IAlbumMapper
    {
        public function fromRow(array $row): AlbumData
        {
            return new AlbumData(
                (int) $row['id'],
                (string) $row['name'],
                (int) $row['year'],
                (int) $row['ownerId'],
                array_map(intval(...), $row['singerIds'] ?? []),
            );
        }

        public function toRow(AlbumData $album): array
        {
            return $album->toArray();
        }
    }
