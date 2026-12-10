<?php

    use App\Api\Controllers\AuthController;
    use App\Auth\Jwt;
    use App\DataAccess\Repositories\File\FileTokenRepository;
    use App\DataAccess\Repositories\File\FileUsersRepository;
    use App\Dal\Helpers\Role;
    use App\Http\Requests\ActivateRequest;
    use App\Http\Requests\EmptyRequest;
    use App\Http\Requests\LoginRequest;
    use App\Http\Requests\RegisterRequest;
    use App\Mail\ActivationMail;
    use App\Service\AuthService;
    use App\Service\TokenService;
    use App\Service\UserService;
    use PHPUnit\Framework\TestCase;

    require_once __DIR__ . '/RecordingMailer.php';

    class AuthApiTest extends TestCase
    {
        private string $usersFile;

        private string $tokensFile;

        private FileUsersRepository $users;

        private FileTokenRepository $tokens;

        private RecordingMailer $mailer;

        private AuthController $controller;

        protected function setUp(): void
        {
            $this->usersFile = tempnam(sys_get_temp_dir(), 'users');
            $this->tokensFile = tempnam(sys_get_temp_dir(), 'tokens');
            file_put_contents($this->usersFile, '[]');
            file_put_contents($this->tokensFile, '[]');
            $this->users = new FileUsersRepository($this->usersFile);
            $this->tokens = new FileTokenRepository($this->tokensFile);
            $this->mailer = new RecordingMailer();
            $tokenService = new TokenService($this->tokens, $this->jwt());
            $userService = new UserService($this->users, $tokenService, new ActivationMail($this->mailer, 'http://hello-docker.loc'));
            $this->controller = new AuthController(new AuthService($userService, $tokenService));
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

        public function test_register_returns_user_without_password()
        {
            $response = $this->controller->register($this->registerRequest('secret'));

            $this->assertEquals(201, $response->status);
            $this->assertEquals([
                'id' => 1,
                'email' => 'ann@hello-docker.loc',
                'active' => false,
                'role' => 'user',
            ], $response->body);
            $this->assertArrayNotHasKey('passwordHash', $response->body);
            $this->assertArrayNotHasKey('activationToken', $response->body);
            $this->assertArrayNotHasKey('token', $response->body);
            $this->assertEquals([], json_decode(file_get_contents($this->tokensFile), true));
            $this->assertStringContainsString($this->activationToken(), $this->mailer->messages[0]['text']);
            $this->assertEquals('ann@hello-docker.loc', $this->mailer->messages[0]['to']);
        }

        public function test_register_rejects_taken_email()
        {
            $this->controller->register($this->registerRequest('secret'));

            $response = $this->controller->register($this->registerRequest('other', 'Ann@hello-docker.loc'));

            $this->assertEquals(409, $response->status);
            $this->assertEquals('Email already taken', $response->body['message']);
        }

        public function test_login_before_activation_is_forbidden()
        {
            $this->controller->register($this->registerRequest('secret'));

            $response = $this->controller->login($this->loginRequest('ann@hello-docker.loc', 'secret'));

            $this->assertEquals(403, $response->status);
            $this->assertEquals('Need activate user', $response->body['message']);
        }

        public function test_activate_then_login()
        {
            $this->controller->register($this->registerRequest('secret'));

            $activated = $this->controller->activate($this->activateRequest($this->activationToken()));
            $missing = $this->controller->activate($this->activateRequest('missing'));
            $ok = $this->controller->login($this->loginRequest('ann@hello-docker.loc', 'secret'));

            $this->assertEquals(200, $activated->status);
            $this->assertTrue($activated->body['active']);
            $this->assertEquals(404, $missing->status);
            $this->assertEquals(200, $ok->status);
            $this->assertEquals('ann@hello-docker.loc', $ok->body['user']['email']);
        }

        public function test_login_and_bad_credentials()
        {
            $this->controller->register($this->registerRequest('secret'));
            $this->controller->activate($this->activateRequest($this->activationToken()));

            $ok = $this->controller->login($this->loginRequest('ann@hello-docker.loc', 'secret'));
            $badPassword = $this->controller->login($this->loginRequest('ann@hello-docker.loc', 'wrong'));
            $badLogin = $this->controller->login($this->loginRequest('missing@hello-docker.loc', 'secret'));

            $this->assertEquals(200, $ok->status);
            $this->assertEquals('ann@hello-docker.loc', $ok->body['user']['email']);
            $this->assertEquals('user', $ok->body['user']['role']);
            $claims = $this->jwt()->parse($ok->body['token']);
            $this->assertEquals($claims['jti'], $this->tokens->getByJti($claims['jti'])->jti);
            $this->assertEquals(1, $claims['userId']);
            $this->assertEquals(401, $badPassword->status);
            $this->assertEquals('Invalid email or password', $badPassword->body['message']);
            $this->assertEquals($badPassword->body, $badLogin->body);
        }

        public function test_second_login_keeps_the_first_token()
        {
            $this->controller->register($this->registerRequest('secret'));
            $this->controller->activate($this->activateRequest($this->activationToken()));
            $this->controller->login($this->loginRequest('ann@hello-docker.loc', 'secret'));
            $again = $this->controller->login($this->loginRequest('ann@hello-docker.loc', 'secret'));

            $stored = json_decode(file_get_contents($this->tokensFile), true);
            $this->assertCount(2, $stored);
            $this->assertEquals($this->jwt()->parse($again->body['token'])['jti'], $stored[1]['jti']);
        }

        public function test_logout_removes_only_the_current_token()
        {
            $this->controller->register($this->registerRequest('secret'));
            $this->controller->activate($this->activateRequest($this->activationToken()));
            $first = $this->controller->login($this->loginRequest('ann@hello-docker.loc', 'secret'));
            $again = $this->controller->login($this->loginRequest('ann@hello-docker.loc', 'secret'));

            $request = $this->emptyRequest();
            $request->jti = $this->jwt()->parse($first->body['token'])['jti'];
            $response = $this->controller->logout($request);

            $this->assertEquals(204, $response->status);
            $this->assertNull($response->body);
            $stored = new FileTokenRepository($this->tokensFile);
            $this->assertNull($stored->getByJti($request->jti));
            $this->assertNotNull($stored->getByJti($this->jwt()->parse($again->body['token'])['jti']));
        }

        public function test_revoke_requires_admin_and_exactly_one_target()
        {
            $this->controller->register($this->registerRequest('secret'));
            $this->controller->activate($this->activateRequest($this->activationToken()));
            $this->controller->login($this->loginRequest('ann@hello-docker.loc', 'secret'));
            $this->controller->login($this->loginRequest('ann@hello-docker.loc', 'secret'));

            $forbidden = $this->controller->revoke($this->revokeRequest(Role::USER->value, ['all' => '1']));
            $neither = $this->controller->revoke($this->revokeRequest(Role::ADMIN->value, []));
            $both = $this->controller->revoke($this->revokeRequest(Role::ADMIN->value, ['userId' => '1', 'all' => '1']));
            $badId = $this->controller->revoke($this->revokeRequest(Role::ADMIN->value, ['userId' => '1abc']));
            $missing = $this->controller->revoke($this->revokeRequest(Role::ADMIN->value, ['userId' => '9']));
            $oneUser = $this->controller->revoke($this->revokeRequest(Role::ADMIN->value, ['userId' => '1']));

            $this->assertEquals(403, $forbidden->status);
            $this->assertEquals(400, $neither->status);
            $this->assertEquals(400, $both->status);
            $this->assertEquals(400, $badId->status);
            $this->assertEquals(404, $missing->status);
            $this->assertEquals(204, $oneUser->status);
            $this->assertEquals([], json_decode(file_get_contents($this->tokensFile), true));
        }

        public function test_revoke_all_clears_every_token()
        {
            $this->controller->register($this->registerRequest('secret'));
            $this->controller->activate($this->activateRequest($this->activationToken()));
            $this->controller->login($this->loginRequest('ann@hello-docker.loc', 'secret'));

            $response = $this->controller->revoke($this->revokeRequest(Role::ADMIN->value, ['all' => '1']));

            $this->assertEquals(204, $response->status);
            $this->assertEquals([], json_decode(file_get_contents($this->tokensFile), true));
        }

        public function test_register_rules()
        {
            $this->assertTrue($this->registerRequest('secret')->validate());

            $badEmail = $this->registerRequest('secret', 'not-an-email');
            $this->assertFalse($badEmail->validate());
            $this->assertEquals(['email' => 'Field must be email'], $badEmail->validationMessages);

            $short = $this->registerRequest('abc');
            $this->assertFalse($short->validate());
            $this->assertEquals(['password' => 'Field length must be at least 4'], $short->validationMessages);

            $missing = $this->registerRequest(null, null);
            $this->assertFalse($missing->validate());
            $this->assertEquals(['email' => 'Field is required'], $missing->validationMessages);
        }

        private function registerRequest(?string $password, ?string $email = 'ann@hello-docker.loc'): RegisterRequest
        {
            return new RegisterRequest('POST', '/api/auth/register', $this->data($password, $email));
        }

        private function loginRequest(string $email, string $password): LoginRequest
        {
            return new LoginRequest('POST', '/api/auth/login', $this->data($password, $email));
        }

        private function activateRequest(string $token): ActivateRequest
        {
            return new ActivateRequest('GET', '/api/auth/activate', $this->data(null, null, $token));
        }

        private function activationToken(): string
        {
            preg_match('/token=([a-f0-9]+)/', $this->mailer->messages[array_key_last($this->mailer->messages)]['text'], $matches);

            return $matches[1];
        }

        private function jwt(?int $ttl = null): Jwt
        {
            return new Jwt((string) getenv('JWT_SECRET'), $ttl ?? (int) getenv('JWT_TTL'));
        }

        private function revokeRequest(string $role, array $params): EmptyRequest
        {
            $data = new stdClass();
            $data->params = $params;
            $request = new EmptyRequest('POST', '/api/auth/revoke', $data);
            $request->role = $role;

            return $request;
        }

        private function emptyRequest(): EmptyRequest
        {
            $data = new stdClass();
            $data->params = [];

            return new EmptyRequest('POST', '/api/auth/logout', $data);
        }

        private function data(?string $password, ?string $email = null, ?string $token = null): stdClass
        {
            $data = new stdClass();
            $data->params = [];
            if ($password !== null) {
                $data->params['password'] = $password;
            }
            if ($email !== null) {
                $data->params['email'] = $email;
            }
            if ($token !== null) {
                $data->params['token'] = $token;
            }

            return $data;
        }
    }
