<?php

    declare(strict_types=1);

    namespace App\Api\Controllers;

    use App\DataAccess\AlbumsRepository;
    use App\Http\Requests\AlbumRequest;
    use App\Http\Response;
    use App\Http\ResponseCode;

    class AlbumController extends BaseController
    {
        public function __construct(private readonly AlbumsRepository $albumsRepository) {}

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
            $removed = $this->albumsRepository->removeById($request->getModel()->id);

            return $removed
                    ? new Response(ResponseCode::NoContent->value)
                    : $this->failResponse(ResponseCode::NotFound, 'No such album');
        }

        public function putAlbum(AlbumRequest $request): Response
        {
            $album = $this->albumsRepository->put($request->getModel());

            return ($album !== null)
                    ? $this->successResponse($album)
                    : $this->failResponse(ResponseCode::NotFound, 'No such album');
        }

        public function postAlbum(AlbumRequest $request): Response
        {
            $album = $this->albumsRepository->post($request->getModel());

            return $this->successResponse($album, ResponseCode::Created);
        }
    }
