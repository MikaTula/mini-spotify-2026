<?php

    use App\Api\Controllers\AuthController;
    use App\Api\Controllers\UserController;
    use App\Auth\Jwt;
    use App\DataAccess\Repositories\File\FileTokenRepository;
    use App\DataAccess\Repositories\File\FileUsersRepository;
    use App\Http\Requests\EmptyRequest;
    use App\Http\Requests\LoginRequest;
    use App\Http\Requests\RegisterRequest;
    use App\Http\Requests\UserMeRequest;
    use App\Http\Requests\UserRequest;
    use App\Mail\ActivationMail;
    use App\Service\AuthService;
    use App\Service\TokenService;
    use App\Service\UserService;
    use PHPUnit\Framework\TestCase;

    require_once __DIR__ . '/RecordingMailer.php';

    class UserApiTest extends TestCase
    {
        private string $usersFile;

        private string $tokensFile;

        private FileUsersRepository $users;

        private FileTokenRepository $tokens;

        private RecordingMailer $mailer;

        private AuthController $auth;

        private UserController $controller;

        protected function setUp(): void
        {
            $this->usersFile = tempnam(sys_get_temp_dir(), 'users');
            $this->tokensFile = tempnam(sys_get_temp_dir(), 'tokens');
            file_put_contents($this->usersFile, '[]');
            file_put_contents($this->tokensFile, '[]');
            $this->users = new FileUsersRepository($this->usersFile);
            $this->tokens = new FileTokenRepository($this->tokensFile);
            $this->mailer = new RecordingMailer();
            $activationMail = new ActivationMail($this->mailer, 'http://hello-docker.loc');
            $tokenService = new TokenService($this->tokens, $this->jwt());
            $userService = new UserService($this->users, $tokenService, $activationMail);
            $this->auth = new AuthController(new AuthService($userService, $tokenService));
            $this->controller = new UserController($userService);
        }

        protected function tearDown(): void
        {
            foreach ([$this->usersFile, $this->tokensFile] as $file) {
                foreach (glob($file . '.*') ?: [] as $backup) {
                    unlink($backup);
                }
                unlink($file);
            }
        }

        public function test_list_and_me_hide_the_password_hash()
        {
            $ann = $this->register('ann');
            $this->register('bob');

            $list = $this->controller->getUsers();
            $me = $this->controller->getMe($this->emptyRequest($ann['id']));
            $card = $this->controller->getUser($this->userRequest(2));

            $this->assertEquals([
                ['id' => 1, 'email' => 'ann@hello-docker.loc', 'active' => false, 'role' => 'user'],
                ['id' => 2, 'email' => 'bob@hello-docker.loc', 'active' => false, 'role' => 'user'],
            ], $list->body);
            $this->assertEquals(['id' => 1, 'email' => 'ann@hello-docker.loc', 'active' => false, 'role' => 'user'], $me->body);
            $this->assertEquals(['id' => 2, 'email' => 'bob@hello-docker.loc', 'active' => false, 'role' => 'user'], $card->body);
            $this->assertArrayNotHasKey('passwordHash', $me->body);

            $missing = $this->controller->getUser($this->userRequest(9));
            $this->assertEquals(404, $missing->status);
            $this->assertEquals('No such user', $missing->body['message']);
        }

        public function test_put_me_rejects_taken_email_and_changes_password()
        {
            $ann = $this->register('ann');
            $this->activateLatest();
            $this->register('bob');

            $conflict = $this->controller->putMe($this->meRequest($ann['id'], ['email' => 'bob@hello-docker.loc']));
            $this->assertEquals(409, $conflict->status);
            $this->assertEquals('Email already taken', $conflict->body['message']);
            $this->assertEquals('ann@hello-docker.loc', $this->users->getById(1)->email);

            $updated = $this->controller->putMe($this->meRequest($ann['id'], ['password' => 'next-secret']));
            $this->assertEquals(200, $updated->status);
            $this->assertEquals(['id' => 1, 'email' => 'ann@hello-docker.loc', 'active' => true, 'role' => 'user'], $updated->body);
            $this->assertArrayNotHasKey('passwordHash', $updated->body);

            $login = $this->auth->login($this->loginRequest('ann@hello-docker.loc', 'next-secret'));
            $this->assertEquals(200, $login->status);
        }

        public function test_delete_me_removes_user_and_tokens()
        {
            $ann = $this->register('ann');
            $this->activateLatest();
            $this->auth->login($this->loginRequest('ann@hello-docker.loc', 'secret'));

            $response = $this->controller->deleteMe($this->emptyRequest($ann['id']));

            $this->assertEquals(204, $response->status);
            $this->assertNull((new FileUsersRepository($this->usersFile))->getById(1));
            $storedTokens = json_decode(file_get_contents($this->tokensFile), true);
            $this->assertEquals([], $storedTokens);
        }

        public function test_password_change_keeps_only_the_current_jti()
        {
            $ann = $this->register('ann');
            $this->activateLatest();
            $first = $this->auth->login($this->loginRequest('ann@hello-docker.loc', 'secret'));
            $current = $this->auth->login($this->loginRequest('ann@hello-docker.loc', 'secret'));
            $currentJti = $this->jwt()->parse($current->body['token'])['jti'];

            $request = $this->meRequest($ann['id'], ['password' => 'next-secret']);
            $request->jti = $currentJti;
            $updated = $this->controller->putMe($request);

            $this->assertEquals(200, $updated->status);
            $stored = new FileTokenRepository($this->tokensFile);
            $this->assertNull($stored->getByJti($this->jwt()->parse($first->body['token'])['jti']));
            $this->assertNotNull($stored->getByJti($currentJti));
        }

        public function test_email_change_removes_every_token()
        {
            $ann = $this->register('ann');
            $this->activateLatest();
            $this->auth->login($this->loginRequest('ann@hello-docker.loc', 'secret'));
            $this->auth->login($this->loginRequest('ann@hello-docker.loc', 'secret'));

            $updated = $this->controller->putMe($this->meRequest($ann['id'], ['email' => 'ann2@hello-docker.loc']));

            $this->assertEquals(200, $updated->status);
            $this->assertFalse($updated->body['active']);
            $this->assertEquals([], json_decode(file_get_contents($this->tokensFile), true));
        }

        private function register(string $login): array
        {
            $response = $this->auth->register(new RegisterRequest(
                'POST',
                '/api/auth/register',
                $this->params(['email' => $login . '@hello-docker.loc', 'password' => 'secret']),
            ));

            return $response->body;
        }

        private function jwt(): Jwt
        {
            return new Jwt((string) getenv('JWT_SECRET'), (int) getenv('JWT_TTL'));
        }

        private function loginRequest(string $email, string $password): LoginRequest
        {
            return new LoginRequest('POST', '/api/auth/login', $this->params([
                'email' => $email,
                'password' => $password,
            ]));
        }

        private function activateLatest(): void
        {
            preg_match('/token=([a-f0-9]+)/', $this->mailer->messages[array_key_last($this->mailer->messages)]['text'], $matches);
            $data = $this->params(['token' => $matches[1]]);
            $this->auth->activate(new \App\Http\Requests\ActivateRequest('GET', '/api/auth/activate', $data));
        }

        private function userRequest(int $id): UserRequest
        {
            return new UserRequest('GET', '/api/users', $this->params(['id' => (string) $id]));
        }

        private function meRequest(int $userId, array $params): UserMeRequest
        {
            $request = new UserMeRequest('PUT', '/api/users/me', $this->params($params));
            $request->userId = $userId;

            return $request;
        }

        private function emptyRequest(int $userId): EmptyRequest
        {
            $request = new EmptyRequest('GET', '/api/users/me', $this->params([]));
            $request->userId = $userId;

            return $request;
        }

        private function params(array $params): stdClass
        {
            $data = new stdClass();
            $data->params = $params;

            return $data;
        }
    }
