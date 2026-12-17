<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper\Redis;

    use App\DataAccess\Mapper\File\FileSongFileMapper;

    // shortcut: redis stores the same JSON document as the file
    class RedisSongFileMapper extends FileSongFileMapper {}
