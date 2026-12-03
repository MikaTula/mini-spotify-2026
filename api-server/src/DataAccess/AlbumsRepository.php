<?php

    declare(strict_types=1);

    namespace App\DataAccess;

    use App\Api\Models\AlbumModel;
    use App\Utils\DataUtils;

    class AlbumsRepository implements IAlbumsRepository
    {
        private array $albums;

        public function __construct(private readonly string $filePath)
        {
            $this->albums = DataUtils::readDataSource($filePath);
        }

        public function getAll(): ?array
        {
            return $this->albums;
        }

        public function getById(int $albumId): ?array
        {
            foreach ($this->albums as $album) {
                if ($album['id'] === $albumId) {
                    return $album;
                }
            }
            return null;
        }

        public function removeById(int $albumId): bool
        {
            foreach ($this->albums as $key => $album) {
                if ($album['id'] === $albumId) {
                    unset($this->albums[$key]);
                    $this->update($this->albums);

                    return true;
                }
            }

            return false;
        }

        public function put(AlbumModel $albumModel): ?array
        {
            foreach ($this->albums as $key => $album) {
                if ($album['id'] === $albumModel->id) {
                    foreach ($albumModel as $param => $value) {
                        if ($param === 'ownerId' || $value === null) {
                            continue;
                        }
                        $this->albums[$key][$param] = $value;
                    }
                    $this->update($this->albums);

                    return $this->albums[$key];
                }
            }

            return null;
        }

        public function post(AlbumModel $album, int $ownerId): array
        {
            $created = [
                'id'       => $this->albums === [] ? 1 : (int) end($this->albums)['id'] + 1,
                'name'     => $album->name,
                'artistId' => $album->artistId,
                'year'     => $album->year,
                'ownerId'  => $ownerId,
            ];
            $this->albums[] = $created;
            $this->update($this->albums);

            return $created;
        }

        private function update(mixed $data): void
        {
            DataUtils::writeDataSource($this->filePath, $data);
        }
    }
