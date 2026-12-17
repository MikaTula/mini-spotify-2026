<?php

    use App\DataAccess\Mapper\File\FileAlbumMapper;
    use App\DataAccess\Mapper\File\FileSongMapper;
    use App\DataAccess\Mapper\Sql\SqlAlbumMapper;
    use App\DataAccess\Mapper\Sql\SqlSongMapper;
    use App\DataAccess\Mapper\Sql\SqlUserMapper;
    use App\Dal\AlbumData;
    use App\Dal\SongData;
    use App\Dal\UserData;
    use PHPUnit\Framework\TestCase;

    require_once(__DIR__ . '/../vendor/autoload.php');

    class MapperTest extends TestCase
    {
        public function test_file_album_roundtrip_keeps_camel_case(): void
        {
            $mapper = new FileAlbumMapper();
            $album = new AlbumData(2, 'A', 1970, 1, [1]);

            $this->assertEquals($album, $mapper->fromRow($mapper->toRow($album)));
            $this->assertArrayHasKey('singerIds', $mapper->toRow($album));
            $this->assertArrayNotHasKey('artistId', $mapper->toRow($album));
        }

        public function test_sql_album_uses_snake_case_columns(): void
        {
            $mapper = new SqlAlbumMapper();
            $row = $mapper->toRow(new AlbumData(2, 'A', 1970, 1, [3]));

            $this->assertSame(['id' => 2, 'name' => 'A', 'year' => 1970, 'owner_id' => 1], $row);
            $this->assertEquals(new AlbumData(2, 'A', 1970, 1, [3]), $mapper->fromRow($row + ['singer_ids' => [3]]));
        }

        public function test_song_mappers_keep_null_album_and_singer_ids(): void
        {
            $song = new SongData(2, 'Loose', null, 1, []);
            $file = new FileSongMapper();
            $this->assertEquals($song, $file->fromRow($file->toRow($song)));

            $sql = new SqlSongMapper();
            $row = $sql->toRow(new SongData(2, 'Loose', null, 1, [12]));
            $this->assertSame(['id' => 2, 'name' => 'Loose', 'album_id' => null, 'owner_id' => 1], $row);
            $this->assertEquals(new SongData(2, 'Loose', null, 1, [12]), $sql->fromRow($row + ['singer_ids' => [12]]));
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
