<?php

    use App\Auth\Jwt;
    use App\DataAccess\Repositories\File\FileTokenRepository;
    use App\DataAccess\Repositories\File\FileUsersRepository;
    use App\Dto\UserDto;
    use App\Http\Middleware\ActiveUserMiddleware;
    use App\Http\Requests\EmptyRequest;
    use App\Http\Response;
    use App\Mail\ActivationMail;
    use App\Service\TokenService;
    use App\Service\UserService;
    use PHPUnit\Framework\TestCase;

    require_once __DIR__ . '/RecordingMailer.php';

    class ActiveUserMiddlewareTest extends TestCase
    {
        private string $file;

        private string $tokensFile;

        protected function setUp(): void
        {
            $this->file = tempnam(sys_get_temp_dir(), 'users');
            $this->tokensFile = tempnam(sys_get_temp_dir(), 'tokens');
            file_put_contents($this->file, '[]');
            file_put_contents($this->tokensFile, '[]');
        }

        protected function tearDown(): void
        {
            foreach ([$this->file, $this->tokensFile] as $file) {
                foreach (glob($file . '.*') ?: [] as $backup) {
                    unlink($backup);
                }
                unlink($file);
            }
        }

        public function test_inactive_user_is_forbidden()
        {
            $users = new FileUsersRepository($this->file);
            $users->post($this->draft());
            $called = false;

            $response = $this->middleware($users)->handle($this->request(1), function () use (&$called) {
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
            $users->post($this->draft());
            $users->activate('token');

            $seen = null;
            $response = $this->middleware($users)->handle($this->request(1), function (EmptyRequest $request) use (&$seen) {
                $seen = $request;

                return new Response(200, ['ok' => true]);
            });

            $this->assertEquals(200, $response->status);
            $this->assertEquals('user', $seen->role);
        }

        public function test_role_comes_from_the_user_record()
        {
            file_put_contents($this->file, json_encode([[
                'id' => 1,
                'email' => 'demo@hello-docker.loc',
                'passwordHash' => 'hash',
                'active' => true,
                'activationToken' => null,
                'role' => 'admin',
            ]]));
            $seen = null;

            $this->middleware(new FileUsersRepository($this->file))->handle($this->request(1), function (EmptyRequest $request) use (&$seen) {
                $seen = $request;

                return new Response(200);
            });

            $this->assertEquals('admin', $seen->role);
        }

        private function draft(): UserDto
        {
            $user = new UserDto();
            $user->email = 'ann@hello-docker.loc';
            $user->passwordHash = 'hash';
            $user->activationToken = 'token';

            return $user;
        }

        private function middleware(FileUsersRepository $users): ActiveUserMiddleware
        {
            $tokens = new TokenService(
                new FileTokenRepository($this->tokensFile),
                new Jwt((string) getenv('JWT_SECRET'), (int) getenv('JWT_TTL')),
            );

            return new ActiveUserMiddleware(new UserService(
                $users,
                $tokens,
                new ActivationMail(new RecordingMailer(), 'http://hello-docker.loc'),
            ));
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
