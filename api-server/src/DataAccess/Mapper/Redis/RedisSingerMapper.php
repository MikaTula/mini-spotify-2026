<?php

    declare(strict_types=1);

    namespace App\DataAccess\Mapper\Redis;

    use App\DataAccess\Mapper\File\FileSingerMapper;

    // shortcut: redis stores the same JSON document as the file
    class RedisSingerMapper extends FileSingerMapper {}
