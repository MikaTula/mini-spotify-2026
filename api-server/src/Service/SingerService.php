<?php

    declare(strict_types=1);

    namespace App\Service;

    use App\Dto\SingerDto;
    use App\DataAccess\IAlbumsRepository;
    use App\DataAccess\ISingersRepository;
    use App\DataAccess\ISongsRepository;
    use App\Dal\SingerData;
    use App\Exception\ServiceException;
    use App\Http\ResponseCode;

    final class SingerService
    {
        public function __construct(
            private readonly ISingersRepository $singers,
            private readonly IAlbumsRepository $albums,
            private readonly ISongsRepository $songs,
        ) {}

        /** @return SingerData[] */
        public function getAll(): array
        {
            return $this->singers->getAll();
        }

        public function getById(int $id): SingerData
        {
            $singer = $this->singers->getById($id);
            if ($singer === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such singer');
            }

            return $singer;
        }

        public function create(SingerDto $singer): SingerData
        {
            return $this->singers->post($singer);
        }

        public function update(SingerDto $singer): SingerData
        {
            $existing = $this->singers->getById($singer->id);
            if ($existing === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such singer');
            }

            $updated = $this->singers->put($singer);
            if ($updated === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such singer');
            }

            return $updated;
        }

        public function delete(int $id): void
        {
            $singer = $this->singers->getById($id);
            if ($singer === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such singer');
            }
            // shortcut: usage check and delete are separate reads/writes
            foreach ($this->albums->getAll() as $album) {
                if (in_array($id, $album->singerIds, true)) {
                    throw new ServiceException(ResponseCode::Conflict, 'Singer is in use');
                }
            }
            foreach ($this->songs->getAll() as $song) {
                if (in_array($id, $song->singerIds, true)) {
                    throw new ServiceException(ResponseCode::Conflict, 'Singer is in use');
                }
            }

            $this->singers->removeById($id);
        }
    }
