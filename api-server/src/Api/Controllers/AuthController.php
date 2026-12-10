<?php

    declare(strict_types=1);

    namespace App\Api\Controllers;

    use App\Http\Requests\ActivateRequest;
    use App\Http\Requests\EmptyRequest;
    use App\Http\Requests\LoginRequest;
    use App\Http\Requests\RegisterRequest;
    use App\Http\Response;
    use App\Http\ResponseCode;
    use App\Service\AuthService;

    class AuthController extends BaseController
    {
        public function __construct(private readonly AuthService $auth) {}

        public function register(RegisterRequest $request): Response
        {
            $model = $request->getModel();

            return $this->call(
                fn(): array => $this->auth->register((string) $model->email, (string) $model->password)->toArray(),
                ResponseCode::Created,
            );
        }

        public function login(LoginRequest $request): Response
        {
            $model = $request->getModel();

            return $this->call(function () use ($model): array {
                $result = $this->auth->login((string) $model->email, (string) $model->password);

                return [
                    'token' => $result['token'],
                    'user' => $result['user']->toArray(),
                ];
            });
        }

        public function activate(ActivateRequest $request): Response
        {
            $token = (string) ($request->getModel()->token ?? '');

            return $this->call(fn(): array => $this->auth->activate($token)->toArray());
        }

        public function logout(EmptyRequest $request): Response
        {
            return $this->call(function () use ($request): null {
                $this->auth->logout((string) $request->jti);

                return null;
            }, ResponseCode::NoContent);
        }

        public function revoke(EmptyRequest $request): Response
        {
            return $this->call(function () use ($request): null {
                $this->auth->revoke($request->role, $request->data->params);

                return null;
            }, ResponseCode::NoContent);
        }
    }
