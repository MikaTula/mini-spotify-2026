<?php

    declare(strict_types=1);

    namespace App\Api\Controllers;

    use App\DataAccess\IAlbumsRepository;
    use App\Http\Requests\AlbumRequest;
    use App\Http\Response;
    use App\Http\ResponseCode;

    class AlbumController extends BaseController
    {
        public function __construct(private readonly IAlbumsRepository $albumsRepository) {}

        public function getAlbums(): Response
        {
            return $this->successResponse($this->albumsRepository->getAll());
        }

        public function getAlbum(AlbumRequest $request): Response
        {
            $album = $this->albumsRepository->getById($request->getModel()->id);

            return ($album !== null)
                    ? $this->successResponse($album)
                    : $this->failResponse(ResponseCode::NotFound, 'No such album');
        }

        public function deleteAlbum(AlbumRequest $request): Response
        {
            $album = $this->albumsRepository->getById($request->getModel()->id);
            if ($album === null) {
                return $this->failResponse(ResponseCode::NotFound, 'No such album');
            }
            if ((int) $album['ownerId'] !== (int) $request->userId) {
                return $this->failResponse(ResponseCode::Forbidden, 'Not the album owner');
            }

            $this->albumsRepository->removeById($request->getModel()->id);

            return new Response(ResponseCode::NoContent->value);
        }

        public function putAlbum(AlbumRequest $request): Response
        {
            $existing = $this->albumsRepository->getById($request->getModel()->id);
            if ($existing === null) {
                return $this->failResponse(ResponseCode::NotFound, 'No such album');
            }
            if ((int) $existing['ownerId'] !== (int) $request->userId) {
                return $this->failResponse(ResponseCode::Forbidden, 'Not the album owner');
            }

            return $this->successResponse($this->albumsRepository->put($request->getModel()));
        }

        public function postAlbum(AlbumRequest $request): Response
        {
            $album = $this->albumsRepository->post($request->getModel(), (int) $request->userId);

            return $this->successResponse($album, ResponseCode::Created);
        }
    }
