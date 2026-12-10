<?php

    declare(strict_types=1);

    namespace App\Api\Controllers;

    use App\Dal\AlbumData;
    use App\Http\Requests\AlbumRequest;
    use App\Http\Response;
    use App\Http\ResponseCode;
    use App\Service\AlbumService;

    class AlbumController extends BaseController
    {
        public function __construct(private readonly AlbumService $albums) {}

        public function getAlbums(): Response
        {
            return $this->call(fn(): array => array_map(
                static fn(AlbumData $album): array => $album->toArray(),
                $this->albums->getAll(),
            ));
        }

        public function getAlbum(AlbumRequest $request): Response
        {
            return $this->call(fn(): array => $this->albums->getById($request->getModel()->id)->toArray());
        }

        public function deleteAlbum(AlbumRequest $request): Response
        {
            return $this->call(function () use ($request): null {
                $this->albums->delete($request->getModel()->id, (int) $request->userId, $request->role);

                return null;
            }, ResponseCode::NoContent);
        }

        public function putAlbum(AlbumRequest $request): Response
        {
            return $this->call(fn(): array => $this->albums->update(
                $request->getModel(),
                (int) $request->userId,
                $request->role,
            )->toArray());
        }

        public function postAlbum(AlbumRequest $request): Response
        {
            return $this->call(
                fn(): array => $this->albums->create($request->getModel(), (int) $request->userId)->toArray(),
                ResponseCode::Created,
            );
        }
    }
