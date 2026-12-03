<?php

    declare(strict_types=1);

    namespace App\Http\Middleware;

    use App\DataAccess\ISessionsRepository;
    use App\Http\Request;
    use App\Http\Response;
    use App\Http\ResponseCode;

    readonly class AuthMiddleware implements IMiddleware
    {
        public function __construct(private ISessionsRepository $sessions) {}

        public function handle(Request $request, callable $next): Response
        {
            $token = $this->bearerToken();
            if ($token === null) {
                return new Response(ResponseCode::Unauthorized->value, ['message' => 'Unauthorized']);
            }

            $session = $this->sessions->getByToken($token);
            if ($session === null) {
                return new Response(ResponseCode::Unauthorized->value, ['message' => 'Unauthorized']);
            }

            $request->userId = (int) $session['userId'];
            $request->token = $token;

            return $next($request);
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
