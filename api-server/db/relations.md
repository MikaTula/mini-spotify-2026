Это диаграмма связей базы данных, откройте предпросмотр Markdown, чтобы её увидеть.

```mermaid
erDiagram
    albums |o--o{ songs : "ON DELETE SET NULL"
    singers ||--o{ singer_links : "singer_id ON DELETE CASCADE"
    albums ||--o{ singer_links : "type album, entity_id, no FK"
    songs ||--o{ singer_links : "type song, entity_id, no FK"
    songs ||--o| song_files : "ON DELETE CASCADE"

    users {
        INT id PK "UNSIGNED AUTO_INCREMENT"
        VARCHAR email UK "255 NOT NULL"
        VARCHAR password_hash "255 NOT NULL"
        TINYINT active "1 NOT NULL"
        VARCHAR activation_token "64 NULL"
        VARCHAR role "16 NOT NULL"
    }
    tokens {
        CHAR jti PK "32 NOT NULL"
        INT user_id "UNSIGNED NOT NULL"
    }
    singers {
        INT id PK "UNSIGNED AUTO_INCREMENT"
        VARCHAR name "80 NOT NULL"
    }
    albums {
        INT id PK "UNSIGNED AUTO_INCREMENT"
        VARCHAR name "20 NOT NULL"
        INT year "NOT NULL"
        INT owner_id "NOT NULL"
    }
    songs {
        INT id PK "UNSIGNED AUTO_INCREMENT"
        VARCHAR name "80 NOT NULL"
        INT album_id FK "UNSIGNED NULL"
        INT owner_id "NOT NULL"
    }
    singer_links {
        ENUM type PK "album or song"
        INT entity_id PK "UNSIGNED NOT NULL, no FK"
        INT singer_id PK, FK "UNSIGNED NOT NULL"
    }
    song_files {
        INT song_id PK, FK "UNSIGNED NOT NULL"
        VARCHAR name "255 NOT NULL"
        INT size "UNSIGNED NOT NULL"
        DATETIME created_at "NOT NULL"
        VARCHAR path "255 NOT NULL"
    }
```

- Первичный ключ `(type, entity_id, singer_id)`: выборка исполнителей альбома или песни идёт по префиксу `(type, entity_id)`.
- `entity_id` указывает на `albums.id` или `songs.id` в зависимости от `type` и внешнего ключа не имеет.
- Удаление альбома обнуляет `songs.album_id` (`ON DELETE SET NULL`). В той же транзакции SQL-репозиторий альбома удаляет строки `singer_links` с `type = album` и этим `entity_id`. `singerIds` песен не меняются.
- Удаление песни в той же транзакции удаляет строки `singer_links` с `type = song` и этим `entity_id`. Каскада с `songs` нет.
- У `singer_id` внешний ключ `ON DELETE CASCADE`, но удаление исполнителя, который ещё есть в `singer_links`, API блокирует раньше (409 `Singer is in use`). File и Redis хранят `singerIds` внутри документа альбома или песни и отдельных строк связи не имеют.
- У песни не больше одного файла: `song_files.song_id` уникален. `path` — путь относительно каталога хранилища, не URL. Удаление песни каскадом убирает строку; байты с диска стирает код.
