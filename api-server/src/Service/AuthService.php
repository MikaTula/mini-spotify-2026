<?php

    declare(strict_types=1);

    namespace App\Service;

    use App\Dal\UserData;
    use App\Dal\Helpers\Role;
    use App\Exception\ServiceException;
    use App\Http\ResponseCode;
    use App\Http\Validators\IntValidator;

    final class AuthService
    {
        public function __construct(
            private readonly UserService $users,
            private readonly TokenService $tokens,
        ) {}

        public function register(string $email, string $password): UserData
        {
            return $this->users->register($email, $password);
        }

        /** @return array{token: string, user: UserData} */
        public function login(string $email, string $password): array
        {
            $user = $this->users->getByEmail($email);
            if ($user === null || !password_verify($password, $user->passwordHash)) {
                throw new ServiceException(ResponseCode::Unauthorized, 'Invalid email or password');
            }
            if (!$user->active) {
                throw new ServiceException(ResponseCode::Forbidden, 'Need activate user');
            }

            return [
                'token' => $this->tokens->issue($user->id, $user->role),
                'user' => $user,
            ];
        }

        public function activate(string $token): UserData
        {
            return $this->users->activate($token);
        }

        public function logout(string $jti): void
        {
            $this->tokens->removeByJti($jti);
        }

        public function revoke(?string $role, array $params): void
        {
            if ($role !== Role::ADMIN->value) {
                throw new ServiceException(ResponseCode::Forbidden, 'Forbidden');
            }

            $hasUserId = array_key_exists('userId', $params);
            $hasAll = array_key_exists('all', $params);
            if ($hasUserId === $hasAll) {
                throw new ServiceException(ResponseCode::InvalidRequest, 'Specify userId or all');
            }
            if ($hasAll) {
                if ((string) $params['all'] !== '1') {
                    throw new ServiceException(ResponseCode::InvalidRequest, 'Specify userId or all');
                }
                $this->tokens->removeAll();

                return;
            }
            if (!(new IntValidator())->isValid('userId', $params)) {
                throw new ServiceException(ResponseCode::InvalidRequest, 'userId must be int');
            }

            $userId = (int) $params['userId'];
            $this->users->requireById($userId);
            $this->tokens->removeByUserId($userId);
        }
    }
