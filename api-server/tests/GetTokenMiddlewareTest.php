<?php

    use App\Http\Middleware\GetTokenMiddleware;
    use App\Http\Requests\EmptyRequest;
    use App\Http\Response;
    use PHPUnit\Framework\TestCase;

    class GetTokenMiddlewareTest extends TestCase
    {
        protected function tearDown(): void
        {
            unset($_SERVER['HTTP_AUTHORIZATION']);
        }

        public function test_empty_get_token_does_nothing()
        {
            unset($_SERVER['HTTP_AUTHORIZATION']);

            $called = false;
            $response = (new GetTokenMiddleware())->handle($this->request(''), function () use (&$called) {
                $called = true;

                return new Response(200);
            });

            $this->assertTrue($called);
            $this->assertArrayNotHasKey('HTTP_AUTHORIZATION', $_SERVER);
            $this->assertEquals(200, $response->status);
        }

        public function test_get_token_is_copied_when_authorization_is_absent()
        {
            unset($_SERVER['HTTP_AUTHORIZATION']);

            $seen = null;
            (new GetTokenMiddleware())->handle($this->request('query-jwt'), function () use (&$seen) {
                $seen = $_SERVER['HTTP_AUTHORIZATION'] ?? null;

                return new Response(200);
            });

            $this->assertEquals('Bearer query-jwt', $seen);
            $this->assertEquals('Bearer query-jwt', $_SERVER['HTTP_AUTHORIZATION']);
        }

        public function test_existing_authorization_is_left_as_is()
        {
            $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer keep-me';

            (new GetTokenMiddleware())->handle($this->request('query-jwt'), fn() => new Response(200));

            $this->assertEquals('Bearer keep-me', $_SERVER['HTTP_AUTHORIZATION']);
        }

        private function request(string $getToken): EmptyRequest
        {
            $data = new stdClass();
            $data->params = ['get_token' => $getToken];

            return new EmptyRequest('GET', '/api/songs/stream', $data);
        }
    }
