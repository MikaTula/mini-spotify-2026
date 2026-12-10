<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\File;

    use App\DataAccess\IUsersRepository;
    use App\DataAccess\Mapper\File\FileUserMapper;
    use App\DataAccess\Mapper\IUserMapper;
    use App\Dal\Helpers\Role;
    use App\Dal\UserData;
    use App\Dto\UserDto;
    use App\Utils\DataUtils;

    class FileUsersRepository implements IUsersRepository
    {
        /** @var UserData[] */
        private array $users;

        public function __construct(
            private readonly string $filePath,
            private readonly IUserMapper $mapper = new FileUserMapper(),
        ) {
            $this->users = $this->read();
        }

        public function getAll(): array
        {
            return $this->users;
        }

        public function getById(int $id): ?UserData
        {
            foreach ($this->users as $user) {
                if ($user->id === $id) {
                    return $user;
                }
            }

            return null;
        }

        public function getByEmail(string $email): ?UserData
        {
            foreach ($this->users as $user) {
                if ($user->email === $email) {
                    return $user;
                }
            }

            return null;
        }

        public function post(UserDto $user): UserData
        {
            $created = new UserData(
                $this->users === [] ? 1 : $this->users[array_key_last($this->users)]->id + 1,
                (string) $user->email,
                (string) $user->passwordHash,
                false,
                (string) $user->activationToken,
                Role::USER->value,
            );
            $this->users[] = $created;
            $this->write();

            return $created;
        }

        public function put(UserDto $draft): ?UserData
        {
            foreach ($this->users as $key => $user) {
                if ($user->id === $draft->id) {
                    $updated = new UserData(
                        $user->id,
                        $draft->email ?? $user->email,
                        $draft->passwordHash ?? $user->passwordHash,
                        $user->active,
                        $user->activationToken,
                        $user->role,
                    );
                    $this->users[$key] = $updated;
                    $this->write();

                    return $updated;
                }
            }

            return null;
        }

        public function prepareActivation(UserDto $draft): ?UserData
        {
            foreach ($this->users as $key => $user) {
                if ($user->id === $draft->id) {
                    $updated = new UserData($user->id, $user->email, $user->passwordHash, false, (string) $draft->activationToken, $user->role);
                    $this->users[$key] = $updated;
                    $this->write();

                    return $updated;
                }
            }

            return null;
        }

        public function activate(string $token): ?UserData
        {
            foreach ($this->users as $key => $user) {
                if ($user->activationToken === $token) {
                    $updated = new UserData($user->id, $user->email, $user->passwordHash, true, null, $user->role);
                    $this->users[$key] = $updated;
                    $this->write();

                    return $updated;
                }
            }

            return null;
        }

        public function removeById(int $id): bool
        {
            foreach ($this->users as $key => $user) {
                if ($user->id === $id) {
                    unset($this->users[$key]);
                    $this->users = array_values($this->users);
                    $this->write();

                    return true;
                }
            }

            return false;
        }

        /** @return UserData[] */
        private function read(): array
        {
            $rows = DataUtils::readDataSource($this->filePath);

            return array_map($this->mapper->fromRow(...), array_values(is_array($rows) ? $rows : []));
        }

        private function write(): void
        {
            DataUtils::writeDataSource($this->filePath, array_map($this->mapper->toRow(...), $this->users));
        }
    }
