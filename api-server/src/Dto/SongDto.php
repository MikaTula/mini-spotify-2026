<?php

    declare(strict_types=1);

    namespace App\Dto;

    class SongDto
    {
        public int $id;

        public ?string $name = null;

        public ?int $albumId = null;

        /** @var int[]|null */
        public ?array $singerIds = null;

        public ?int $ownerId = null;
    }
