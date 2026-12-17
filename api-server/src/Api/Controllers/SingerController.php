<?php

    declare(strict_types=1);

    namespace App\Api\Controllers;

    use App\Dal\SingerData;
    use App\Http\Requests\SingerRequest;
    use App\Http\Response;
    use App\Http\ResponseCode;
    use App\Service\SingerService;

    class SingerController extends BaseController
    {
        public function __construct(private readonly SingerService $singers) {}

        public function getSingers(): Response
        {
            return $this->call(fn(): array => array_map(
                static fn(SingerData $singer): array => $singer->toArray(),
                $this->singers->getAll(),
            ));
        }

        public function getSinger(SingerRequest $request): Response
        {
            return $this->call(fn(): array => $this->singers->getById($request->getModel()->id)->toArray());
        }

        public function deleteSinger(SingerRequest $request): Response
        {
            return $this->call(function () use ($request): null {
                $this->singers->delete($request->getModel()->id);

                return null;
            }, ResponseCode::NoContent);
        }

        public function putSinger(SingerRequest $request): Response
        {
            return $this->call(fn(): array => $this->singers->update($request->getModel())->toArray());
        }

        public function postSinger(SingerRequest $request): Response
        {
            return $this->call(
                fn(): array => $this->singers->create($request->getModel())->toArray(),
                ResponseCode::Created,
            );
        }
    }
