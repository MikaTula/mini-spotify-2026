<?php

    declare(strict_types=1);

    namespace App\Api\Controllers;

    use App\Api\Models\UserModel;
    use App\DataAccess\ISessionsRepository;
    use App\DataAccess\IUsersRepository;
    use App\Http\Requests\ActivateRequest;
    use App\Http\Requests\EmptyRequest;
    use App\Http\Requests\LoginRequest;
    use App\Http\Requests\RegisterRequest;
    use App\Http\Response;
    use App\Http\ResponseCode;
    use App\Mail\ActivationMail;

    class AuthController extends BaseController
    {
        public function __construct(
            private readonly IUsersRepository $usersRepository,
            private readonly ISessionsRepository $sessionsRepository,
            private readonly ActivationMail $activationMail,
        ) {}

        public function register(RegisterRequest $request): Response
        {
            $model = $request->getModel();
            $email = strtolower((string) $model->email);
            if ($this->usersRepository->getByEmail($email) !== null) {
                return $this->failResponse(ResponseCode::Conflict, 'Email already taken');
            }

            $activationToken = bin2hex(random_bytes(32));
            $user = $this->usersRepository->post(
                $email,
                password_hash($model->password, PASSWORD_DEFAULT),
                $activationToken,
            );
            $this->activationMail->send($email, $activationToken);
            $session = $this->sessionsRepository->post($user['id']);

            return $this->successResponse([
                'token' => $session['token'],
                'user' => UserModel::forResponse($user),
            ], ResponseCode::Created);
        }

        public function login(LoginRequest $request): Response
        {
            $model = $request->getModel();
            $user = $this->usersRepository->getByEmail(strtolower((string) $model->email));
            if ($user === null || !password_verify($model->password, $user['passwordHash'])) {
                return $this->failResponse(ResponseCode::Unauthorized, 'Invalid email or password');
            }
            if (!$user['active']) {
                return $this->failResponse(ResponseCode::Forbidden, 'Need activate user');
            }

            $session = $this->sessionsRepository->post($user['id']);

            return $this->successResponse([
                'token' => $session['token'],
                'user' => UserModel::forResponse($user),
            ]);
        }

        public function activate(ActivateRequest $request): Response
        {
            $token = (string) ($request->getModel()->token ?? '');
            $user = $this->usersRepository->activate($token);

            return ($user !== null)
                    ? $this->successResponse(UserModel::forResponse($user))
                    : $this->failResponse(ResponseCode::NotFound, 'No such activation');
        }

        public function logout(EmptyRequest $request): Response
        {
            $this->sessionsRepository->removeByToken((string) $request->token);

            return new Response(ResponseCode::NoContent->value);
        }
    }
