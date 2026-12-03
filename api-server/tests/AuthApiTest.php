<?php

    use App\Api\Controllers\AuthController;
    use App\DataAccess\FileSessionsRepository;
    use App\DataAccess\FileUsersRepository;
    use App\Http\Requests\ActivateRequest;
    use App\Http\Requests\EmptyRequest;
    use App\Http\Requests\LoginRequest;
    use App\Http\Requests\RegisterRequest;
    use App\Mail\ActivationMail;
    use PHPUnit\Framework\TestCase;

    require_once __DIR__ . '/RecordingMailer.php';

    class AuthApiTest extends TestCase
    {
        private string $usersFile;

        private string $sessionsFile;

        private FileUsersRepository $users;

        private FileSessionsRepository $sessions;

        private RecordingMailer $mailer;

        private AuthController $controller;

        protected function setUp(): void
        {
            $this->usersFile = tempnam(sys_get_temp_dir(), 'users');
            $this->sessionsFile = tempnam(sys_get_temp_dir(), 'sessions');
            file_put_contents($this->usersFile, '[]');
            file_put_contents($this->sessionsFile, '[]');
            $this->users = new FileUsersRepository($this->usersFile);
            $this->sessions = new FileSessionsRepository($this->sessionsFile);
            $this->mailer = new RecordingMailer();
            $this->controller = new AuthController(
                $this->users,
                $this->sessions,
                new ActivationMail($this->mailer, 'http://hello-docker.loc'),
            );
        }

        protected function tearDown(): void
        {
            foreach ([$this->usersFile, $this->sessionsFile] as $file) {
                foreach (glob($file . '.*') ?: [] as $backup) {
                    unlink($backup);
                }
                unlink($file);
            }
        }

        public function test_register_returns_token_without_password()
        {
            $response = $this->controller->register($this->registerRequest('secret'));

            $this->assertEquals(201, $response->status);
            $this->assertEquals([
                'id' => 1,
                'email' => 'ann@hello-docker.loc',
                'active' => false,
            ], $response->body['user']);
            $this->assertArrayNotHasKey('passwordHash', $response->body['user']);
            $this->assertArrayNotHasKey('activationToken', $response->body['user']);
            $this->assertEquals(
                $response->body['token'],
                $this->sessions->getByToken($response->body['token'])['token'],
            );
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
            $this->assertNotSame(
                $this->sessions->getByToken($ok->body['token']),
                null,
            );
            $this->assertEquals(401, $badPassword->status);
            $this->assertEquals('Invalid email or password', $badPassword->body['message']);
            $this->assertEquals($badPassword->body, $badLogin->body);
        }

        public function test_second_login_keeps_the_first_token()
        {
            $this->controller->register($this->registerRequest('secret'));
            $this->controller->activate($this->activateRequest($this->activationToken()));
            $again = $this->controller->login($this->loginRequest('ann@hello-docker.loc', 'secret'));

            $stored = json_decode(file_get_contents($this->sessionsFile), true);
            $this->assertCount(2, $stored);
            $this->assertEquals($again->body['token'], $stored[1]['token']);
        }

        public function test_logout_removes_only_the_current_token()
        {
            $registered = $this->controller->register($this->registerRequest('secret'));
            $this->controller->activate($this->activateRequest($this->activationToken()));
            $again = $this->controller->login($this->loginRequest('ann@hello-docker.loc', 'secret'));

            $request = $this->emptyRequest();
            $request->token = $registered->body['token'];
            $response = $this->controller->logout($request);

            $this->assertEquals(204, $response->status);
            $this->assertNull($response->body);
            $stored = new FileSessionsRepository($this->sessionsFile);
            $this->assertNull($stored->getByToken($registered->body['token']));
            $this->assertNotNull($stored->getByToken($again->body['token']));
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
