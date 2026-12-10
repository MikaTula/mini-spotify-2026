<?php

    declare(strict_types=1);

    namespace App\Service;

    use App\Auth\Jwt;
    use App\DataAccess\ITokenRepository;
    use App\Dal\TokenData;
    use RuntimeException;

    final class TokenService
    {
        public function __construct(
            private readonly ITokenRepository $tokens,
            private readonly Jwt $jwt,
        ) {}

        public static function fromEnv(ITokenRepository $tokens): self
        {
            $jwtSecret = getenv('JWT_SECRET');
            $jwtTtl = getenv('JWT_TTL');
            if (!is_string($jwtSecret) || strlen($jwtSecret) < 32 || !is_string($jwtTtl) || (int) $jwtTtl <= 0) {
                throw new RuntimeException('JWT_SECRET must be at least 32 characters and JWT_TTL must be a positive integer');
            }

            return new self($tokens, new Jwt($jwtSecret, (int) $jwtTtl));
        }

        public function issue(int $userId, string $role): string
        {
            // jti назначает репозиторий
            $token = $this->tokens->post(new TokenData('', $userId));

            return $this->jwt->issue($userId, $role, $token->jti);
        }

        /** @return array{userId: int, role: string, jti: string} */
        public function parse(string $token): array
        {
            return $this->jwt->parse($token);
        }

        public function getByJti(string $jti): ?TokenData
        {
            return $this->tokens->getByJti($jti);
        }

        public function removeByJti(string $jti): void
        {
            $this->tokens->removeByJti($jti);
        }

        public function removeByUserId(int $userId): void
        {
            $this->tokens->removeByUserId($userId);
        }

        public function removeByUserIdExcept(int $userId, string $jti): void
        {
            $this->tokens->removeByUserIdExcept($userId, $jti);
        }

        public function removeAll(): void
        {
            $this->tokens->removeAll();
        }
    }
