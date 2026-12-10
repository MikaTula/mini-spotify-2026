<?php

    declare(strict_types=1);

    namespace App\Service;

    use App\DataAccess\IUsersRepository;
    use App\Dal\UserData;
    use App\Dto\UserDto;
    use App\Exception\ServiceException;
    use App\Http\ResponseCode;
    use App\Mail\ActivationMail;

    final class UserService
    {
        public function __construct(
            private readonly IUsersRepository $users,
            private readonly TokenService $tokens,
            private readonly ActivationMail $activationMail,
        ) {}

        public function getAll(): array
        {
            return $this->users->getAll();
        }

        public function getById(int $id): ?UserData
        {
            return $this->users->getById($id);
        }

        public function getByEmail(string $email): ?UserData
        {
            return $this->users->getByEmail(strtolower($email));
        }

        public function requireById(int $id): UserData
        {
            $user = $this->getById($id);
            if ($user === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such user');
            }

            return $user;
        }

        public function register(string $email, string $password): UserData
        {
            $email = strtolower($email);
            if ($this->users->getByEmail($email) !== null) {
                throw new ServiceException(ResponseCode::Conflict, 'Email already taken');
            }

            $activationToken = bin2hex(random_bytes(32));
            $draft = new UserDto();
            $draft->email = $email;
            $draft->passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $draft->activationToken = $activationToken;
            $user = $this->users->post($draft);
            $this->activationMail->send($email, $activationToken);

            return $user;
        }

        public function activate(string $token): UserData
        {
            $user = $this->users->activate($token);
            if ($user === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such activation');
            }

            return $user;
        }

        public function update(int $userId, ?string $email, ?string $password, ?string $jti): UserData
        {
            $current = $this->requireById($userId);
            $email = $email !== null ? strtolower($email) : null;
            if ($email !== null && $email !== $current->email && $this->users->getByEmail($email) !== null) {
                throw new ServiceException(ResponseCode::Conflict, 'Email already taken');
            }

            $passwordHash = $password !== null ? password_hash($password, PASSWORD_DEFAULT) : null;
            $draft = new UserDto();
            $draft->id = $userId;
            $draft->email = $email;
            $draft->passwordHash = $passwordHash;
            $updated = $this->users->put($draft);
            if ($email !== null && $email !== $current->email) {
                $activationToken = bin2hex(random_bytes(32));
                $activation = new UserDto();
                $activation->id = $userId;
                $activation->activationToken = $activationToken;
                $updated = $this->users->prepareActivation($activation);
                $this->activationMail->send($email, $activationToken);
                $this->tokens->removeByUserId($userId);
            } elseif ($passwordHash !== null) {
                $this->tokens->removeByUserIdExcept($userId, (string) $jti);
            }
            if ($updated === null) {
                throw new ServiceException(ResponseCode::NotFound, 'No such user');
            }

            return $updated;
        }

        public function delete(int $userId): void
        {
            $this->tokens->removeByUserId($userId);
            $this->users->removeById($userId);
        }
    }
