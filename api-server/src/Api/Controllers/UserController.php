<?php

    declare(strict_types=1);

    namespace App\Api\Controllers;

    use App\Api\Models\UserModel;
    use App\DataAccess\ISessionsRepository;
    use App\DataAccess\IUsersRepository;
    use App\Http\Requests\EmptyRequest;
    use App\Http\Requests\UserMeRequest;
    use App\Http\Requests\UserRequest;
    use App\Http\Response;
    use App\Http\ResponseCode;
    use App\Mail\ActivationMail;

    class UserController extends BaseController
    {
        public function __construct(
            private readonly IUsersRepository $usersRepository,
            private readonly ISessionsRepository $sessionsRepository,
            private readonly ActivationMail $activationMail,
        ) {}

        public function getUsers(): Response
        {
            $users = array_map(
                static fn(array $user): array => UserModel::forResponse($user),
                $this->usersRepository->getAll(),
            );

            return $this->successResponse($users);
        }

        public function getUser(UserRequest $request): Response
        {
            $user = $this->usersRepository->getById($request->getModel()->id);

            return ($user !== null)
                    ? $this->successResponse(UserModel::forResponse($user))
                    : $this->failResponse(ResponseCode::NotFound, 'No such user');
        }

        public function getMe(EmptyRequest $request): Response
        {
            $user = $this->usersRepository->getById((int) $request->userId);

            return ($user !== null)
                    ? $this->successResponse(UserModel::forResponse($user))
                    : $this->failResponse(ResponseCode::NotFound, 'No such user');
        }

        public function putMe(UserMeRequest $request): Response
        {
            $current = $this->usersRepository->getById((int) $request->userId);
            if ($current === null) {
                return $this->failResponse(ResponseCode::NotFound, 'No such user');
            }

            $model = $request->getModel();
            $email = $model->email !== null ? strtolower($model->email) : null;
            if ($email !== null && $email !== $current['email']) {
                if ($this->usersRepository->getByEmail($email) !== null) {
                    return $this->failResponse(ResponseCode::Conflict, 'Email already taken');
                }
            }

            $passwordHash = $model->password !== null
                    ? password_hash($model->password, PASSWORD_DEFAULT)
                    : null;
            $updated = $this->usersRepository->put((int) $request->userId, $email, $passwordHash);
            if ($email !== null && $email !== $current['email']) {
                $activationToken = bin2hex(random_bytes(32));
                $updated = $this->usersRepository->prepareActivation((int) $request->userId, $activationToken);
                $this->activationMail->send($email, $activationToken);
            }

            return $this->successResponse(UserModel::forResponse($updated));
        }

        public function deleteMe(EmptyRequest $request): Response
        {
            $this->sessionsRepository->removeByUserId((int) $request->userId);
            $this->usersRepository->removeById((int) $request->userId);

            return new Response(ResponseCode::NoContent->value);
        }
    }
