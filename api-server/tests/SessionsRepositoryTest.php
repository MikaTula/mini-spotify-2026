<?php

    use App\DataAccess\FileSessionsRepository;
    use PHPUnit\Framework\TestCase;

    class SessionsRepositoryTest extends TestCase
    {
        private string $file;

        protected function setUp(): void
        {
            $this->file = tempnam(sys_get_temp_dir(), 'sessions');
            file_put_contents($this->file, '[]');
        }

        protected function tearDown(): void
        {
            foreach (glob($this->file . '.*') ?: [] as $backup) {
                unlink($backup);
            }
            unlink($this->file);
        }

        public function test_post_and_find_keeps_previous_token()
        {
            $repo = new FileSessionsRepository($this->file);

            $first = $repo->post(1);
            $second = $repo->post(1);

            $this->assertNotSame($first['token'], $second['token']);
            $this->assertSame(64, strlen($first['token']));
            $this->assertEquals($first, $repo->getByToken($first['token']));
            $this->assertEquals($second, (new FileSessionsRepository($this->file))->getByToken($second['token']));
            $this->assertNull($repo->getByToken('missing'));
        }

        public function test_remove_token_and_user()
        {
            $repo = new FileSessionsRepository($this->file);
            $kept = $repo->post(2);
            $first = $repo->post(1);
            $second = $repo->post(1);

            $this->assertFalse($repo->removeByToken('missing'));
            $this->assertTrue($repo->removeByToken($first['token']));
            $this->assertNull((new FileSessionsRepository($this->file))->getByToken($first['token']));

            $repo->removeByUserId(1);
            $fresh = new FileSessionsRepository($this->file);
            $this->assertNull($fresh->getByToken($second['token']));
            $this->assertEquals($kept, $fresh->getByToken($kept['token']));
        }
    }
