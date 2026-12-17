<?php

    declare(strict_types=1);

    namespace App\Service;

    use App\Dto\AlbumDto;
    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\ISingersRepository;
    use App\DataAccess\ISongsRepository;
    use App\Dal\AlbumData;
    use App\Dal\Helpers\Role;
    use App\Exception\ServiceException;
    use App\Http\ResponseCode;

    final class AlbumService
    {
        public function __construct(
            private readonly IAlbumsRepository $albums,
            private readonly ISongsRepository $songs,
            private readonly ISingersRepository $singers,
        ) {}

        /** @return AlbumData[] */
        public function getAll(): array
        {
            return $this->albums->getAll();
        }

        public function getById(int $id): AlbumData
        {
            $album = $this->albums->getById($id);
            if ($album === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such album');
            }

            return $album;
        }

        public function create(AlbumDto $album, int $ownerId): AlbumData
        {
            $this->assertSingers($album->singerIds);
            $album->ownerId = $ownerId; // из токена, не из тела

            return $this->albums->post($album);
        }

        public function update(AlbumDto $album, int $userId, ?string $role): AlbumData
        {
            $existing = $this->albums->getById($album->id);
            if ($existing === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such album');
            }
            if ($role !== Role::ADMIN->value && $existing->ownerId !== $userId) {
                throw new ServiceException(ResponseCode::Forbidden, 'Not the album owner');
            }
            $this->assertSingers($album->singerIds);

            $updated = $this->albums->put($album);
            if ($updated === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such album');
            }

            return $updated;
        }

        public function delete(int $id, int $userId, ?string $role): void
        {
            $album = $this->albums->getById($id);
            if ($album === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such album');
            }
            if ($role !== Role::ADMIN->value && $album->ownerId !== $userId) {
                throw new ServiceException(ResponseCode::Forbidden, 'Not the album owner');
            }

            $this->songs->detachAlbum($id);
            $this->albums->removeById($id);
        }

        /** @param int[]|null $singerIds */
        private function assertSingers(?array $singerIds): void
        {
            if ($singerIds === null || $singerIds === []) {
                return;
            }
            foreach ($singerIds as $singerId) {
                if ($this->singers->getById($singerId) === null) {
                    throw new ServiceException(ResponseCode::NotFound, 'No such singer');
                }
            }
        }
    }
