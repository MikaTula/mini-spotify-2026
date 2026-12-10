<?php

    declare(strict_types=1);

    namespace App\Http\Middleware;

    use App\Exception\JwtException;
    use App\Http\Request;
    use App\Http\Response;
    use App\Http\ResponseCode;
    use App\Service\TokenService;

    readonly class AuthMiddleware implements IMiddleware
    {
        public function __construct(private TokenService $tokens) {}

        public function handle(Request $request, callable $next): Response
        {
            $headerToken = $this->bearerToken();
            if ($headerToken === null) {
                return $this->unauthorized();
            }

            try {
                $claims = $this->tokens->parse($headerToken);
            } catch (JwtException) {
                return $this->unauthorized();
            }

            $stored = $this->tokens->getByJti($claims['jti']);
            if ($stored === null || $stored->userId !== $claims['userId']) {
                return $this->unauthorized();
            }

            $request->userId = $claims['userId'];
            $request->jti = $claims['jti'];

            return $next($request);
        }

        private function unauthorized(): Response
        {
            return new Response(ResponseCode::Unauthorized->value, ['message' => 'Unauthorized']);
        }

        private function bearerToken(): ?string
        {
            $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
            if (!is_string($header) || !str_starts_with($header, 'Bearer ')) {
                return null;
            }

            $token = trim(substr($header, 7));

            return $token === '' ? null : $token;
        }
    }
