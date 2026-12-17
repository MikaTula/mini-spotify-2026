<?php

    declare(strict_types=1);

    namespace App\Http\Middleware;

    use App\Http\Request;
    use App\Http\Response;

    readonly class GetTokenMiddleware implements IMiddleware
    {
        public function handle(Request $request, callable $next): Response
        {
            $token = $this->queryToken($request);
            if ($token !== null && !$this->hasAuthorization()) {
                $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
            }

            return $next($request);
        }

        private function queryToken(Request $request): ?string
        {
            $params = $request->data->params ?? null;
            if (!is_array($params) || !array_key_exists('get_token', $params)) {
                return null;
            }

            $token = $params['get_token'];
            if (!is_string($token) || $token === '') {
                return null;
            }

            return $token;
        }

        private function hasAuthorization(): bool
        {
            $header = $_SERVER['HTTP_AUTHORIZATION'] ?? null;

            return is_string($header) && $header !== '';
        }
    }
