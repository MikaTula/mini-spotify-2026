<?php

    use App\Dto\SingerDto;
    use App\DataAccess\Repositories\File\FileSingersRepository;
    use App\Dal\SingerData;
    use PHPUnit\Framework\TestCase;

    require_once(__DIR__ . '/../vendor/autoload.php');

    class SingersRepositoryTest extends TestCase
    {
        private string $file;

        private array $singers = [
            ['id' => 1, 'name' => 'Singer 1'],
            ['id' => 3, 'name' => 'Singer 3'],
        ];

        protected function setUp(): void
        {
            $this->file = tempnam(sys_get_temp_dir(), 'singers');
            file_put_contents($this->file, json_encode($this->singers));
        }

        protected function tearDown(): void
        {
            foreach (glob($this->file . '.*') ?: [] as $backup) {
                unlink($backup);
            }
            unlink($this->file);
        }

        public function test_reads_and_writes_singers()
        {
            $repo = new FileSingersRepository($this->file);

            $this->assertEquals($this->singers, array_map(
                static fn(SingerData $singer): array => $singer->toArray(),
                $repo->getAll(),
            ));

            $model = new SingerDto();
            $model->name = 'Singer 12';
            $created = $repo->post($model);
            $this->assertEquals(['id' => 4, 'name' => 'Singer 12'], $created->toArray());

            $rename = new SingerDto();
            $rename->id = 1;
            $this->assertEquals('Singer 1', $repo->put($rename)->name);
            $rename->name = 'Renamed';
            $this->assertEquals('Renamed', $repo->put($rename)->name);

            $this->assertTrue($repo->removeById(1));
            $this->assertNull((new FileSingersRepository($this->file))->getById(1));
            $this->assertEquals('Singer 3', (new FileSingersRepository($this->file))->getById(3)->name);
        }
    }
