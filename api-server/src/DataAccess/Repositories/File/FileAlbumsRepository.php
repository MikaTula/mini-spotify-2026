<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\File;

    use App\Dto\AlbumDto;
    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\Mapper\File\FileAlbumMapper;
    use App\DataAccess\Mapper\IAlbumMapper;
    use App\Dal\AlbumData;
    use App\Utils\DataUtils;

    class FileAlbumsRepository implements IAlbumsRepository
    {
        /** @var AlbumData[] */
        private array $albums;

        public function __construct(
            private readonly string $filePath,
            private readonly IAlbumMapper $mapper = new FileAlbumMapper(),
        ) {
            $this->albums = $this->read();
        }

        public function getAll(): array
        {
            return $this->albums;
        }

        public function getById(int $albumId): ?AlbumData
        {
            foreach ($this->albums as $album) {
                if ($album->id === $albumId) {
                    return $album;
                }
            }

            return null;
        }

        public function removeById(int $albumId): bool
        {
            foreach ($this->albums as $key => $album) {
                if ($album->id === $albumId) {
                    unset($this->albums[$key]);
                    $this->albums = array_values($this->albums);
                    $this->write();

                    return true;
                }
            }

            return false;
        }

        public function put(AlbumDto $album): ?AlbumData
        {
            foreach ($this->albums as $key => $stored) {
                if ($stored->id === $album->id) {
                    $updated = new AlbumData(
                        $stored->id,
                        $album->name ?? $stored->name,
                        $album->year ?? $stored->year,
                        $stored->ownerId,
                        DataUtils::uniqueIds($album->singerIds ?? $stored->singerIds),
                    );
                    $this->albums[$key] = $updated;
                    $this->write();

                    return $updated;
                }
            }

            return null;
        }

        public function post(AlbumDto $album): AlbumData
        {
            $created = new AlbumData(
                $this->albums === [] ? 1 : $this->albums[array_key_last($this->albums)]->id + 1,
                (string) $album->name,
                (int) $album->year,
                (int) $album->ownerId,
                DataUtils::uniqueIds($album->singerIds ?? []),
            );
            $this->albums[] = $created;
            $this->write();

            return $created;
        }

        /** @return AlbumData[] */
        private function read(): array
        {
            $rows = DataUtils::readDataSource($this->filePath);

            return array_map($this->mapper->fromRow(...), array_values(is_array($rows) ? $rows : []));
        }

        private function write(): void
        {
            DataUtils::writeDataSource($this->filePath, array_map($this->mapper->toRow(...), $this->albums));
        }
    }
