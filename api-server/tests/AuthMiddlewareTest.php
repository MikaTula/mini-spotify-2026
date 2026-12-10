<?php

    use App\Auth\Jwt;
    use App\DataAccess\ITokenRepository;
    use App\Dal\TokenData;
    use App\Service\TokenService;
    use App\Http\Middleware\AuthMiddleware;
    use App\Http\Requests\EmptyRequest;
    use App\Http\Response;
    use PHPUnit\Framework\TestCase;

    class AuthMiddlewareTest extends TestCase
    {
        protected function tearDown(): void
        {
            unset($_SERVER['HTTP_AUTHORIZATION']);
        }

        public function test_missing_token_is_unauthorized()
        {
            unset($_SERVER['HTTP_AUTHORIZATION']);
            $tokens = $this->createMock(ITokenRepository::class);
            $tokens->expects($this->never())->method('getByJti');

            $called = false;
            $response = (new AuthMiddleware(new TokenService($tokens, $this->jwt())))->handle($this->request(), function () use (&$called) {
                $called = true;

                return new Response(200);
            });

            $this->assertFalse($called);
            $this->assertEquals(401, $response->status);
            $this->assertEquals('Unauthorized', $response->body['message']);
        }

        public function test_broken_token_is_unauthorized()
        {
            $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer not-a-jwt';
            $tokens = $this->createMock(ITokenRepository::class);
            $tokens->expects($this->never())->method('getByJti');

            $response = (new AuthMiddleware(new TokenService($tokens, $this->jwt())))->handle($this->request(), fn() => new Response(200));

            $this->assertEquals(401, $response->status);
        }

        public function test_expired_token_is_unauthorized_while_the_row_remains()
        {
            $jwt = $this->jwt(-10);
            $token = $jwt->issue(4, 'user', 'still-there');
            $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
            $tokens = $this->createMock(ITokenRepository::class);
            $tokens->method('getByJti')->willReturn(new TokenData('still-there', 4));

            $called = false;
            $response = (new AuthMiddleware(new TokenService($tokens, $jwt)))->handle($this->request(), function () use (&$called) {
                $called = true;

                return new Response(200);
            });

            $this->assertFalse($called);
            $this->assertEquals(401, $response->status);
        }

        public function test_missing_jti_is_unauthorized()
        {
            $token = $this->jwt()->issue(4, 'user', 'missing');
            $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
            $tokens = $this->createMock(ITokenRepository::class);
            $tokens->method('getByJti')->with('missing')->willReturn(null);

            $called = false;
            $response = (new AuthMiddleware(new TokenService($tokens, $this->jwt())))->handle($this->request(), function () use (&$called) {
                $called = true;

                return new Response(200);
            });

            $this->assertFalse($called);
            $this->assertEquals(401, $response->status);
        }

        public function test_user_id_mismatch_is_unauthorized()
        {
            $token = $this->jwt()->issue(4, 'user', 'live');
            $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
            $tokens = $this->createMock(ITokenRepository::class);
            $tokens->method('getByJti')->with('live')->willReturn(new TokenData('live', 9));

            $called = false;
            $response = (new AuthMiddleware(new TokenService($tokens, $this->jwt())))->handle($this->request(), function () use (&$called) {
                $called = true;

                return new Response(200);
            });

            $this->assertFalse($called);
            $this->assertEquals(401, $response->status);
        }

        public function test_known_token_reaches_the_handler()
        {
            $token = $this->jwt()->issue(4, 'admin', 'good-jti');
            $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
            $tokens = $this->createMock(ITokenRepository::class);
            $tokens->method('getByJti')->with('good-jti')->willReturn(new TokenData('good-jti', 4));

            $seen = null;
            $response = (new AuthMiddleware(new TokenService($tokens, $this->jwt())))->handle($this->request(), function (EmptyRequest $request) use (&$seen) {
                $seen = $request;

                return new Response(200, ['ok' => true]);
            });

            $this->assertEquals(4, $seen->userId);
            $this->assertEquals('good-jti', $seen->jti);
            $this->assertNull($seen->role);
            $this->assertEquals(200, $response->status);
        }

        private function jwt(?int $ttl = null): Jwt
        {
            return new Jwt((string) getenv('JWT_SECRET'), $ttl ?? (int) getenv('JWT_TTL'));
        }

        private function request(): EmptyRequest
        {
            $data = new stdClass();
            $data->params = [];

            return new EmptyRequest('GET', '/api/users/me', $data);
        }
    }
