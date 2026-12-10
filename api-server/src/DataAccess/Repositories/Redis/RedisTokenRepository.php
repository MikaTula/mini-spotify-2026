<?php

    declare(strict_types=1);

    namespace App\DataAccess\Repositories\Redis;

    use App\DataAccess\ITokenRepository;
    use App\DataAccess\Mapper\ITokenMapper;
    use App\DataAccess\Mapper\Redis\RedisTokenMapper;
    use App\Dal\TokenData;
    use Redis;

    class RedisTokenRepository implements ITokenRepository
    {
        // shortcut: one JSON document, same shape as the file; per-id keys if queries appear
        public const KEY = 'mini-spotify:tokens';

        public function __construct(
            private readonly Redis $redis,
            private readonly ITokenMapper $mapper = new RedisTokenMapper(),
            private readonly string $key = self::KEY,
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
            foreach ($this->read() as $token) {
                if ($token->jti === $jti) {
                    return $token;
                }
            }

            return null;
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
            $tokens = $this->read();
            $fn($tokens);
            $this->redis->set($this->key, json_encode(array_map($this->mapper->toRow(...), $tokens)));
        }

        /** @return TokenData[] */
        private function read(): array
        {
            $raw = $this->redis->get($this->key);
            if (!is_string($raw) || $raw === '') {
                return [];
            }
            $decoded = json_decode($raw, true);

            return array_map($this->mapper->fromRow(...), array_values(is_array($decoded) ? $decoded : []));
        }
    }
