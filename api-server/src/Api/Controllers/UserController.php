<?php

    declare(strict_types=1);

    namespace App\Api\Controllers;

    use App\Dal\UserData;
    use App\Http\Requests\EmptyRequest;
    use App\Http\Requests\UserMeRequest;
    use App\Http\Requests\UserRequest;
    use App\Http\Response;
    use App\Http\ResponseCode;
    use App\Service\UserService;

    class UserController extends BaseController
    {
        public function __construct(private readonly UserService $users) {}

        public function getUsers(): Response
        {
            return $this->call(fn(): array => array_map(
                static fn(UserData $user): array => $user->toArray(),
                $this->users->getAll(),
            ));
        }

        public function getUser(UserRequest $request): Response
        {
            return $this->call(fn(): array => $this->users->requireById($request->getModel()->id)->toArray());
        }

        public function getMe(EmptyRequest $request): Response
        {
            return $this->call(fn(): array => $this->users->requireById((int) $request->userId)->toArray());
        }

        public function putMe(UserMeRequest $request): Response
        {
            $model = $request->getModel();

            return $this->call(fn(): array => $this->users->update(
                (int) $request->userId,
                $model->email,
                $model->password,
                $request->jti,
            )->toArray());
        }

        public function deleteMe(EmptyRequest $request): Response
        {
            return $this->call(function () use ($request): null {
                $this->users->delete((int) $request->userId);

                return null;
            }, ResponseCode::NoContent);
        }
    }
