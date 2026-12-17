<?php

    declare(strict_types=1);

    namespace App\Service;

    use App\Dto\SongDto;
    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\ISingersRepository;
    use App\DataAccess\ISongsRepository;
    use App\Dal\Helpers\Role;
    use App\Dal\SongData;
    use App\Exception\ServiceException;
    use App\Http\ResponseCode;

    final class SongService
    {
        public function __construct(
            private readonly ISongsRepository $songs,
            private readonly IAlbumsRepository $albums,
            private readonly ISingersRepository $singers,
            private readonly SongFileService $files,
        ) {}

        /** @return SongData[] */
        public function getAll(): array
        {
            return $this->songs->getAll();
        }

        public function getById(int $id): SongData
        {
            $song = $this->songs->getById($id);
            if ($song === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such song');
            }

            return $song;
        }

        public function create(SongDto $song, int $ownerId): SongData
        {
            $this->assertAlbum($song->albumId);
            $this->assertSingers($song->singerIds);
            $song->ownerId = $ownerId; // из токена, не из тела

            return $this->songs->post($song);
        }

        public function update(SongDto $song, int $userId, ?string $role): SongData
        {
            $existing = $this->songs->getById($song->id);
            if ($existing === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such song');
            }
            if ($role !== Role::ADMIN->value && $existing->ownerId !== $userId) {
                throw new ServiceException(ResponseCode::Forbidden, 'Not the song owner');
            }
            $this->assertAlbum($song->albumId);
            $this->assertSingers($song->singerIds);

            $updated = $this->songs->put($song);
            if ($updated === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such song');
            }

            return $updated;
        }

        public function delete(int $id, int $userId, ?string $role): void
        {
            $song = $this->songs->getById($id);
            if ($song === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such song');
            }
            if ($role !== Role::ADMIN->value && $song->ownerId !== $userId) {
                throw new ServiceException(ResponseCode::Forbidden, 'Not the song owner');
            }

            $this->files->remove($id);
            $this->songs->removeById($id);
        }

        private function assertAlbum(?int $albumId): void
        {
            if ($albumId === null || $albumId === 0) {
                return;
            }
            if ($this->albums->getById($albumId) === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such album');
            }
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
