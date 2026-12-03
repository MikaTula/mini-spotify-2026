<?php

    declare(strict_types=1);

    namespace App\DataAccess;

    use App\Utils\DataUtils;

    class FileUsersRepository implements IUsersRepository
    {
        private array $users;

        public function __construct(private readonly string $filePath)
        {
            $this->users = DataUtils::readDataSource($filePath);
        }

        public function getAll(): array
        {
            return $this->users;
        }

        public function getById(int $id): ?array
        {
            foreach ($this->users as $user) {
                if ($user['id'] === $id) {
                    return $user;
                }
            }

            return null;
        }

        public function getByEmail(string $email): ?array
        {
            foreach ($this->users as $user) {
                if ($user['email'] === $email) {
                    return $user;
                }
            }

            return null;
        }

        public function post(string $email, string $passwordHash, string $activationToken): array
        {
            $created = [
                'id' => $this->users === [] ? 1 : (int) end($this->users)['id'] + 1,
                'email' => $email,
                'passwordHash' => $passwordHash,
                'active' => false,
                'activationToken' => $activationToken,
            ];
            $this->users[] = $created;
            $this->update($this->users);

            return $created;
        }

        public function put(int $id, ?string $email, ?string $passwordHash): ?array
        {
            foreach ($this->users as $key => $user) {
                if ($user['id'] === $id) {
                    if ($email !== null) {
                        $this->users[$key]['email'] = $email;
                    }
                    if ($passwordHash !== null) {
                        $this->users[$key]['passwordHash'] = $passwordHash;
                    }
                    $this->update($this->users);

                    return $this->users[$key];
                }
            }

            return null;
        }

        public function prepareActivation(int $id, string $token): ?array
        {
            foreach ($this->users as $key => $user) {
                if ($user['id'] === $id) {
                    $this->users[$key]['active'] = false;
                    $this->users[$key]['activationToken'] = $token;
                    $this->update($this->users);

                    return $this->users[$key];
                }
            }

            return null;
        }

        public function activate(string $token): ?array
        {
            foreach ($this->users as $key => $user) {
                if ($user['activationToken'] === $token) {
                    $this->users[$key]['active'] = true;
                    $this->users[$key]['activationToken'] = null;
                    $this->update($this->users);

                    return $this->users[$key];
                }
            }

            return null;
        }

        public function removeById(int $id): bool
        {
            foreach ($this->users as $key => $user) {
                if ($user['id'] === $id) {
                    unset($this->users[$key]);
                    $this->users = array_values($this->users);
                    $this->update($this->users);

                    return true;
                }
            }

            return false;
        }

        private function update(mixed $data): void
        {
            DataUtils::writeDataSource($this->filePath, $data);
        }
    }
