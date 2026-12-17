<?php

    declare(strict_types=1);

    namespace App\Api\Controllers;

    use App\Dal\SongData;
    use App\Exception\ServiceException;
    use App\Http\Requests\SongFileRequest;
    use App\Http\Requests\SongRequest;
    use App\Http\Response;
    use App\Http\ResponseCode;
    use App\Service\SongFileService;
    use App\Service\SongService;

    class SongController extends BaseController
    {
        public function __construct(
            private readonly SongService $songs,
            private readonly ?SongFileService $files = null,
        ) {}

        public function getSongs(): Response
        {
            return $this->call(fn(): array => array_map(
                static fn(SongData $song): array => $song->toArray(),
                $this->songs->getAll(),
            ));
        }

        public function getSong(SongRequest $request): Response
        {
            return $this->call(fn(): array => $this->songs->getById($request->getModel()->id)->toArray());
        }

        public function deleteSong(SongRequest $request): Response
        {
            return $this->call(function () use ($request): null {
                $this->songs->delete($request->getModel()->id, (int) $request->userId, $request->role);

                return null;
            }, ResponseCode::NoContent);
        }

        public function putSong(SongRequest $request): Response
        {
            return $this->call(fn(): array => $this->songs->update(
                $request->getModel(),
                (int) $request->userId,
                $request->role,
            )->toArray());
        }

        public function postSong(SongRequest $request): Response
        {
            return $this->call(
                fn(): array => $this->songs->create($request->getModel(), (int) $request->userId)->toArray(),
                ResponseCode::Created,
            );
        }

        public function postFile(SongFileRequest $request): Response
        {
            return $this->call(fn(): array => $this->fileService()->store(
                $request->songId(),
                $request->data->params['file'] ?? null,
                (int) $request->userId,
                $request->role,
            )->toArray(), ResponseCode::Created);
        }

        public function getFile(SongFileRequest $request): Response
        {
            return $this->fileResponse(fn(): Response => $this->fileService()->send($request->songId(), $request->range(), true));
        }

        public function getStream(SongFileRequest $request): Response
        {
            return $this->fileResponse(fn(): Response => $this->fileService()->send($request->songId(), $request->range(), false));
        }

        private function fileService(): SongFileService
        {
            return $this->files ?? throw new ServiceException(ResponseCode::NotFound, 'No such file');
        }

        private function fileResponse(callable $action): Response
        {
            try {
                return $action();
            } catch (ServiceException $e) {
                return $this->failResponse($e->status, $e->getMessage());
            }
        }
    }
