<?php

    use App\DataAccess\ISessionsRepository;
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
            $sessions = $this->createMock(ISessionsRepository::class);
            $sessions->expects($this->never())->method('getByToken');

            $called = false;
            $response = (new AuthMiddleware($sessions))->handle($this->request(), function () use (&$called) {
                $called = true;

                return new Response(200);
            });

            $this->assertFalse($called);
            $this->assertEquals(401, $response->status);
            $this->assertEquals('Unauthorized', $response->body['message']);
        }

        public function test_unknown_token_is_unauthorized()
        {
            $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer missing';
            $sessions = $this->createMock(ISessionsRepository::class);
            $sessions->method('getByToken')->with('missing')->willReturn(null);

            $called = false;
            $response = (new AuthMiddleware($sessions))->handle($this->request(), function () use (&$called) {
                $called = true;

                return new Response(200);
            });

            $this->assertFalse($called);
            $this->assertEquals(401, $response->status);
        }

        public function test_known_token_reaches_the_handler()
        {
            $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer good-token';
            $sessions = $this->createMock(ISessionsRepository::class);
            $sessions->method('getByToken')->with('good-token')->willReturn([
                'token' => 'good-token',
                'userId' => 4,
            ]);

            $seen = null;
            $response = (new AuthMiddleware($sessions))->handle($this->request(), function (EmptyRequest $request) use (&$seen) {
                $seen = $request;

                return new Response(200, ['ok' => true]);
            });

            $this->assertEquals(4, $seen->userId);
            $this->assertEquals('good-token', $seen->token);
            $this->assertEquals(200, $response->status);
        }

        private function request(): EmptyRequest
        {
            $data = new stdClass();
            $data->params = [];

            return new EmptyRequest('GET', '/api/users/me', $data);
        }
    }
