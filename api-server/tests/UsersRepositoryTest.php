<?php

    use App\DataAccess\Repositories\File\FileUsersRepository;
    use App\Dto\UserDto;
    use PHPUnit\Framework\TestCase;

    class UsersRepositoryTest extends TestCase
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

        public function test_post_get_and_login_lookup()
        {
            $repo = new FileUsersRepository($this->file);

            $created = $repo->post($this->draft('ann@hello-docker.loc', 'hash', 'token-ann'));

            $this->assertEquals(1, $created->id);
            $this->assertEquals('ann@hello-docker.loc', $created->email);
            $this->assertEquals('user', $created->role);
            $this->assertFalse($created->active);
            $this->assertEquals($created, (new FileUsersRepository($this->file))->getById(1));
            $this->assertEquals($created, $repo->getByEmail('ann@hello-docker.loc'));
            $this->assertNull($repo->getByEmail('other@hello-docker.loc'));
            $this->assertNull($repo->getById(9));
        }

        public function test_put_skips_null_fields()
        {
            $repo = new FileUsersRepository($this->file);
            $repo->post($this->draft('ann@hello-docker.loc', 'hash', 'token-ann'));

            $updated = $repo->put($this->draft('anna@hello-docker.loc', null, null, 1));

            $this->assertEquals('anna@hello-docker.loc', $updated->email);
            $this->assertEquals('hash', $updated->passwordHash);
            $this->assertEquals($updated, (new FileUsersRepository($this->file))->getById(1));
            $this->assertNull($repo->put($this->draft('nope@hello-docker.loc', null, null, 9)));
        }

        public function test_removeById()
        {
            $repo = new FileUsersRepository($this->file);
            $repo->post($this->draft('ann@hello-docker.loc', 'hash', 'token-ann'));
            $second = $repo->post($this->draft('bob@hello-docker.loc', 'hash2', 'token-bob'));

            $this->assertFalse($repo->removeById(9));
            $this->assertTrue($repo->removeById(1));
            $this->assertNull((new FileUsersRepository($this->file))->getById(1));
            $this->assertEquals($second, (new FileUsersRepository($this->file))->getById(2));
        }

        public function test_activate_clears_the_token()
        {
            $repo = new FileUsersRepository($this->file);
            $repo->post($this->draft('ann@hello-docker.loc', 'hash', 'token-ann'));

            $activated = $repo->activate('token-ann');

            $this->assertTrue($activated->active);
            $this->assertNull($activated->activationToken);
            $this->assertNull($repo->activate('token-ann'));
        }

        private function draft(string $email, ?string $hash, ?string $token, ?int $id = null): UserDto
        {
            $user = new UserDto();
            $user->id = $id;
            $user->email = $email;
            $user->passwordHash = $hash;
            $user->activationToken = $token;

            return $user;
        }
    }
