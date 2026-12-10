<?php

    use App\Dal\TokenData;
    use App\DataAccess\Repositories\File\FileTokenRepository;
    use PHPUnit\Framework\TestCase;

    class TokenRepositoryTest extends TestCase
    {
        private string $file;

        protected function setUp(): void
        {
            $this->file = tempnam(sys_get_temp_dir(), 'tokens');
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
            $repo = new FileTokenRepository($this->file);

            $first = $repo->post($this->token(1));
            $second = $repo->post($this->token(1));

            $this->assertNotSame($first->jti, $second->jti);
            $this->assertSame(32, strlen($first->jti));
            $this->assertEquals($first, $repo->getByJti($first->jti));
            $this->assertEquals($second, (new FileTokenRepository($this->file))->getByJti($second->jti));
            $this->assertNull($repo->getByJti('missing'));
        }

        public function test_remove_token_and_user()
        {
            $repo = new FileTokenRepository($this->file);
            $kept = $repo->post($this->token(2));
            $first = $repo->post($this->token(1));
            $second = $repo->post($this->token(1));

            $this->assertFalse($repo->removeByJti('missing'));
            $this->assertTrue($repo->removeByJti($first->jti));
            $this->assertNull((new FileTokenRepository($this->file))->getByJti($first->jti));

            $repo->removeByUserId(1);
            $fresh = new FileTokenRepository($this->file);
            $this->assertNull($fresh->getByJti($second->jti));
            $this->assertEquals($kept, $fresh->getByJti($kept->jti));
        }

        public function test_remove_user_keeps_named_jti_and_remove_all_clears_the_file()
        {
            $repo = new FileTokenRepository($this->file);
            $kept = $repo->post($this->token(1));
            $repo->post($this->token(1));
            $other = $repo->post($this->token(2));

            $repo->removeByUserIdExcept(1, $kept->jti);

            $fresh = new FileTokenRepository($this->file);
            $this->assertEquals($kept, $fresh->getByJti($kept->jti));
            $this->assertEquals($other, $fresh->getByJti($other->jti));
            $this->assertCount(2, json_decode(file_get_contents($this->file), true));

            $repo->removeAll();
            $this->assertEquals([], json_decode(file_get_contents($this->file), true));
            $this->assertNull($fresh->getByJti($kept->jti));
        }

        private function token(int $userId): TokenData
        {
            return new TokenData('', $userId);
        }
    }
