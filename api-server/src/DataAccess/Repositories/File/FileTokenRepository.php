<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\File;

    use App\DataAccess\ITokenRepository;
    use App\DataAccess\Mapper\File\FileTokenMapper;
    use App\DataAccess\Mapper\ITokenMapper;
    use App\Dal\TokenData;
    use App\Utils\DataUtils;
    use RuntimeException;

    class FileTokenRepository implements ITokenRepository
    {
        public function __construct(
            private readonly string $filePath,
            private readonly ITokenMapper $mapper = new FileTokenMapper(),
        ) {}

        public function post(TokenData $token): TokenData
        {
            $created = new TokenData(bin2hex(random_bytes(16)), $token->userId);
            $this->change(function (array &$tokens) use ($created): void {
                $tokens[] = $created;
            });

            return $created;
        }

        public function getByJti(string $jti): ?TokenData
        {
            // shortcut: мёртвые jti лежат до logout или revoke, вычищать при чтении когда файл станет большим
            return $this->locked(LOCK_SH, function () use ($jti): ?TokenData {
                foreach ($this->read() as $token) {
                    if ($token->jti === $jti) {
                        return $token;
                    }
                }

                return null;
            });
        }

        public function removeByJti(string $jti): bool
        {
            $removed = false;
            $this->change(function (array &$tokens) use ($jti, &$removed): void {
                $remaining = array_values(array_filter(
                    $tokens,
                    static fn(TokenData $token): bool => $token->jti !== $jti,
                ));
                $removed = count($remaining) !== count($tokens);
                $tokens = $remaining;
            });

            return $removed;
        }

        public function removeByUserId(int $userId): void
        {
            $this->change(function (array &$tokens) use ($userId): void {
                $tokens = array_values(array_filter(
                    $tokens,
                    static fn(TokenData $token): bool => $token->userId !== $userId,
                ));
            });
        }

        public function removeByUserIdExcept(int $userId, string $jti): void
        {
            $this->change(function (array &$tokens) use ($userId, $jti): void {
                $tokens = array_values(array_filter(
                    $tokens,
                    static fn(TokenData $token): bool => $token->userId !== $userId || $token->jti === $jti,
                ));
            });
        }

        public function removeAll(): void
        {
            $this->change(function (array &$tokens): void {
                $tokens = [];
            });
        }

        private function change(callable $fn): void
        {
            $this->locked(LOCK_EX, function () use ($fn): void {
                $tokens = $this->read();
                $fn($tokens);
                DataUtils::writeDataSource($this->filePath, array_map($this->mapper->toRow(...), $tokens));
            });
        }

        private function locked(int $mode, callable $fn): mixed
        {
            $lock = fopen($this->filePath . '.lock', 'c');
            if ($lock === false) {
                throw new RuntimeException('Cannot lock tokens');
            }
            flock($lock, $mode);
            try {
                return $fn();
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }

        /** @return TokenData[] */
        private function read(): array
        {
            $raw = is_file($this->filePath) ? file_get_contents($this->filePath) : '';
            $decoded = json_decode($raw === false ? '' : $raw, true);

            return array_map($this->mapper->fromRow(...), array_values(is_array($decoded) ? $decoded : []));
        }
    }
