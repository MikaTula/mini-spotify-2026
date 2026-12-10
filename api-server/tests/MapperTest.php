<?php

    use App\DataAccess\Mapper\File\FileAlbumMapper;
    use App\DataAccess\Mapper\Sql\SqlAlbumMapper;
    use App\DataAccess\Mapper\Sql\SqlUserMapper;
    use App\Dal\AlbumData;
    use App\Dal\UserData;
    use PHPUnit\Framework\TestCase;

    require_once(__DIR__ . '/../vendor/autoload.php');

    class MapperTest extends TestCase
    {
        public function test_file_album_roundtrip_keeps_camel_case(): void
        {
            $mapper = new FileAlbumMapper();
            $album = new AlbumData(2, 'A', 1, 1970, 1);

            $this->assertEquals($album, $mapper->fromRow($mapper->toRow($album)));
            $this->assertArrayHasKey('artistId', $mapper->toRow($album));
        }

        public function test_sql_album_uses_snake_case_columns(): void
        {
            $mapper = new SqlAlbumMapper();
            $row = $mapper->toRow(new AlbumData(2, 'A', 3, 1970, 1));

            $this->assertSame(['id' => 2, 'name' => 'A', 'artist_id' => 3, 'year' => 1970, 'owner_id' => 1], $row);
            $this->assertEquals(new AlbumData(2, 'A', 3, 1970, 1), $mapper->fromRow($row));
        }

        public function test_sql_user_active_zero_is_false(): void
        {
            $mapper = new SqlUserMapper();
            $user = $mapper->fromRow([
                'id' => '1',
                'email' => 'demo@hello-docker.loc',
                'password_hash' => 'hash',
                'active' => '0',
                'activation_token' => null,
                'role' => '',
            ]);

            $this->assertFalse($user->active);
            $this->assertSame('user', $user->role);
            $this->assertSame(0, (new SqlUserMapper())->toRow(new UserData(1, 'a@b.c', 'hash', false, null, 'user'))['active']);
        }
    }
