<?php

    declare(strict_types=1);

    namespace App\DataAccess;

    use App\Utils\DataUtils;

    class FileSessionsRepository implements ISessionsRepository
    {
        private array $sessions;

        public function __construct(private readonly string $filePath)
        {
            $this->sessions = DataUtils::readDataSource($filePath);
        }

        public function post(int $userId): array
        {
            $created = [
                'token' => bin2hex(random_bytes(32)),
                'userId' => $userId,
            ];
            $this->sessions[] = $created;
            $this->update($this->sessions);

            return $created;
        }

        public function getByToken(string $token): ?array
        {
            foreach ($this->sessions as $session) {
                if ($session['token'] === $token) {
                    return $session;
                }
            }

            return null;
        }

        public function removeByToken(string $token): bool
        {
            foreach ($this->sessions as $key => $session) {
                if ($session['token'] === $token) {
                    unset($this->sessions[$key]);
                    $this->sessions = array_values($this->sessions);
                    $this->update($this->sessions);

                    return true;
                }
            }

            return false;
        }

        public function removeByUserId(int $userId): void
        {
            $remaining = array_values(array_filter(
                $this->sessions,
                static fn(array $session): bool => $session['userId'] !== $userId,
            ));
            if (count($remaining) === count($this->sessions)) {
                return;
            }

            $this->sessions = $remaining;
            $this->update($this->sessions);
        }

        private function update(mixed $data): void
        {
            DataUtils::writeDataSource($this->filePath, $data);
        }
    }
