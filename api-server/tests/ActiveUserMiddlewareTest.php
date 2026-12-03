<?php

    use App\DataAccess\FileUsersRepository;
    use App\Http\Middleware\ActiveUserMiddleware;
    use App\Http\Requests\EmptyRequest;
    use App\Http\Response;
    use PHPUnit\Framework\TestCase;

    class ActiveUserMiddlewareTest extends TestCase
    {
        private string $file;

        protected function setUp(): void
        {
            $this->file = tempnam(sys_get_temp_dir(), 'users');
            file_put_contents($this->file, '[]');
        }

        protected function tearDown(): void
        {
            foreach (glob($this->file . '.*') ?: [] as $backup) {
                unlink($backup);
            }
            unlink($this->file);
        }

        public function test_inactive_user_is_forbidden()
        {
            $users = new FileUsersRepository($this->file);
            $users->post('ann@hello-docker.loc', 'hash', 'token');
            $called = false;

            $response = (new ActiveUserMiddleware($users))->handle($this->request(1), function () use (&$called) {
                $called = true;

                return new Response(200);
            });

            $this->assertFalse($called);
            $this->assertEquals(403, $response->status);
            $this->assertEquals('Need activate user', $response->body['message']);
        }

        public function test_active_user_passes()
        {
            $users = new FileUsersRepository($this->file);
            $users->post('ann@hello-docker.loc', 'hash', 'token');
            $users->activate('token');

            $response = (new ActiveUserMiddleware($users))->handle($this->request(1), fn() => new Response(200, ['ok' => true]));

            $this->assertEquals(200, $response->status);
        }

        private function request(int $userId): EmptyRequest
        {
            $data = new stdClass();
            $data->params = [];
            $request = new EmptyRequest('GET', '/api/users/me', $data);
            $request->userId = $userId;

            return $request;
        }
    }
