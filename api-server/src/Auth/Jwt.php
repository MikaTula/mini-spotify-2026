<?php

    declare(strict_types=1);

    namespace App\Auth;

    use App\Exception\JwtException;
    use DomainException;
    use Firebase\JWT\JWT as FirebaseJwt;
    use Firebase\JWT\Key;
    use InvalidArgumentException;
    use TypeError;
    use UnexpectedValueException;

    final class Jwt
    {
        public function __construct(
            private readonly string $secret,
            private readonly int $ttl,
        ) {}

        public function issue(int $userId, string $role, string $jti): string
        {
            $now = time();

            return FirebaseJwt::encode([
                'userId' => $userId,
                'role' => $role,
                'jti' => $jti,
                'iat' => $now,
                'exp' => $now + $this->ttl,
            ], $this->secret, 'HS256');
        }

        /** @return array{userId: int, role: string, jti: string} */
        public function parse(string $token): array
        {
            try {
                $decoded = FirebaseJwt::decode($token, new Key($this->secret, 'HS256'));
            } catch (UnexpectedValueException|DomainException|InvalidArgumentException|TypeError) {
                throw new JwtException('Invalid token');
            }

            $userId = $decoded->userId ?? null;
            $role = $decoded->role ?? null;
            $jti = $decoded->jti ?? null;
            if ((!is_int($userId) && !is_string($userId)) || !is_string($role) || $role === '' || !is_string($jti) || $jti === '') {
                throw new JwtException('Invalid token');
            }

            return [
                'userId' => (int) $userId,
                'role' => $role,
                'jti' => $jti,
            ];
        }
    }
