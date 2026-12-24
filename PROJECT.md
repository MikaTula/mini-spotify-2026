# mini-spotify

Учебный музыкальный сервис на PHP. Сейчас в нём свой небольшой HTTP-слой и API альбомов, песен, исполнителей, регистрации и пользователей. Как поднять стенд (Nginx, PHP 8.5, MySQL, Redis, phpMyAdmin, Redis Commander, Mailpit), описано в [README.md](README.md).

## Что это за приложение

Сервер читает и пишет данные через репозитории за интерфейсами `IAlbumsRepository`, `ISongsRepository`, `ISongFilesRepository`, `ISingersRepository`, `IUsersRepository` и `ITokenRepository`. Какое хранилище собрать, решает `REPOSITORY` в `api-server/.env`: `file`, `sql` или `redis`. Класс `RepositoryType` по этому значению отдаёт провайдер, провайдер — шесть репозиториев. Файлы лежат в `api-server/resources/input` (`albums.txt`, `songs.txt`, `song_files.txt`, `singers.txt`, `users.txt`, `tokens.txt`). При каждой записи файла `DataUtils` кладёт рядом копию с суффиксом даты и времени и подменяет файл через временный файл и `rename`. SQL — таблицы `users`, `singers`, `albums`, `songs`, `song_files`, `singer_links` и `tokens` в MySQL `cm_api_server`. У альбома больше нет `artist_id`: исполнители альбома и песни лежат в одной таблице `singer_links` (`type` — `album` или `song`, `entity_id` без внешнего ключа). У песни `album_id` может быть NULL, внешний ключ на альбом — `ON DELETE SET NULL`. У `singer_links` внешний ключ только у `singer_id` (`ON DELETE CASCADE`); пока строки связи есть, API отвечает 409 и до удаления исполнителя не доходит. Строки связи альбома и песни удаляет код SQL-репозитория в той же транзакции, что и сама запись, не каскад с `entity_id`. Redis — ключи `mini-spotify:albums`, `mini-spotify:songs`, `mini-spotify:song-files`, `mini-spotify:singers`, `mini-spotify:users` и `mini-spotify:tokens` с тем же JSON, что и файлы. Байты песни лежат отдельно в `api-server/storage/songs/` и общие для всех трёх хранилищ. В каталоге Nginx этот путь закрыт. В ответе API поля `path` нет. В JSON у альбома и песни есть `singerIds`. Данные трёх хранилищ не общие. Запись альбома или песни и замена строк связки идут одной транзакцией. В SQL у связки нет колонки позиции, поэтому при чтении id исполнителей возвращаются по возрастанию.

Тестовый набор заливает консольный сидер. Из каталога `docker`: `docker compose exec cm-api-server php db/seed.php`. Он читает `REPOSITORY`, для SQL сначала удаляет таблицы в порядке внешних ключей и заново применяет `db/schema.sql`, затем записывает двух пользователей, трёх исполнителей (id 1, 3 и 12), четыре альбома и три песни. У трёх альбомов в `singerIds` один прежний id исполнителя, у альбома `test album MK1` список пустой. Песни: одна в альбоме, одна без альбома, одна с пустым `singerIds`. Токены остаются пустыми. После смены `REPOSITORY` сидер запускают снова.

Контроллеры не вызывают репозитории: между ними стоят `AlbumService`, `SongService`, `SingerService`, `AuthService`, `UserService` и `TokenService`. `AlbumService` получает ещё репозиторий песен: удаление альбома не удаляет песни, а вызывает `detachAlbum`, чтобы в file и Redis `albumId` стал null так же, как в SQL делает `ON DELETE SET NULL`. `singerIds` песни при этом не меняются. `TokenService::fromEnv` читает `JWT_SECRET` и `JWT_TTL` после загрузки `.env`. Регистрация, вход и карточка пользователя идут через `AuthController` и `UserController`.

Точка входа — `api-server/index.php`. Корень сайта в Nginx — каталог `api-server`. Несуществующие пути Nginx отдаёт в `index.php`, поэтому запросы `/api/...` доходят до роутера.

Клиент по адресу http://hello-docker.loc/app/ — Angular-приложение из каталога `api-client` (исходники в `api-client/src`, сборка `npm ci && npm run build` пишет файлы в `api-client/dist`, Nginx раздаёт их и отдаёт `index.html` на SPA-маршруты). Старый статический плеер на Plyr лежит в `api-client/legacy/index.html` и открывается по http://hello-docker.loc/app/legacy/. Пошаговый учебник по сборке и раздаче Angular — в `examples/angular/` (http://hello-docker.loc/examples/angular/). Каталог `examples` — отдельные примеры работы с MySQL, Redis и почтой, к API они не относятся.

## Как устроен запрос

1. `RequestUtils` берёт метод, путь и параметры: GET из query, POST из тела формы, PUT и DELETE из тела `application/x-www-form-urlencoded`.
2. `Router` ищет маршрут с тем же методом и путём.
3. По сигнатуре метода контроллера выбирается класс запроса. Если аргументов нет, используется `EmptyRequest`.
4. `with()` на маршруте задаёт список классов мидлварей. `app.php` по этому списку берёт готовые объекты из карты. Сейчас в карте `GetTokenMiddleware`, `AuthMiddleware` и `ActiveUserMiddleware`. На GET `/api/songs/file` и GET `/api/songs/stream` первым идёт `GetTokenMiddleware`: непустой query `get_token` копируется в `Authorization: Bearer <get_token>`, если заголовка ещё нет. Уже заданный `Authorization` он не затирает и JWT не разбирает. POST `/api/songs/file` этот мидлварь не получает. Дальше авторизация читает заголовок `Authorization: Bearer <jwt>`. JWT подписан HS256, в claims лежат `userId`, `role`, `jti`, `iat`, `exp`. Секрет и срок жизни — `JWT_SECRET` и `JWT_TTL` из env. Подпись проверяется библиотекой `firebase/php-jwt`. Дальше `jti` ищется в хранилище токенов выбранного `REPOSITORY` (файл `tokens.txt`, таблица `tokens` или ключ `mini-spotify:tokens`): записи нет или её `userId` не равен claim — статус 401 и `{ "message": "Unauthorized" }`. То же для битой подписи, истёкшего `exp` и для случая, когда пользователя с этим `userId` уже нет. Роль для прав берётся не из токена, а из записи пользователя: `ActiveUserMiddleware` пишет её в запрос. Если пользователь ещё не подтвердил email, этот мидлварь отвечает 403 и `{ "message": "Need activate user" }`, контроллер не вызывается. Неизвестное имя в списке останавливает запрос исключением.
5. `ValidatorMiddleware` прогоняет правила `Request::rules()`: `required`, `int`, `ids`, `email`, `min:N`, `max:N`. Отсутствующее необязательное поле правила длины, `email` и `ids` пропускают. `ids` принимает строку id через запятую (`1,3`) или массив `singerIds[]`. Пустая строка и пустой массив — пустой список. Повторы схлопываются, порядок первого вхождения сохраняется. Правило `int` массив не принимает.
6. Контроллер возвращает `Response` со HTTP-статусом и телом. Успешный ответ — само тело в JSON (`Content-Type: application/json`). Ошибка валидации — статус 400 и объект сообщений по полям. Ненайденные альбом, песня, исполнитель, пользователь и неизвестный путь — статус 404 и JSON `{ "message": "..." }`. Чужой альбом или песня при изменении или удалении — 403. Занятый email и исполнитель, который ещё указан у альбома или песни, — 409. Удаление отдаёт 204 без тела. Пароль в хранилище пишется как хеш (`passwordHash` в файле и Redis, колонка `password_hash` в SQL), в ответах его нет. Email при регистрации и смене приводится к нижнему регистру.

`AlbumRequest` и `SongRequest` собирают DTO через `netresearch/jsonmapper`. Перед маппингом `singerIds` уже разобран в `int[]`. Нет ключа — в DTO `null` (на PUT поле не меняется, на POST репозиторий пишет пустой список). Пустой список в теле очищает исполнителей и у альбома, и у песни. У песни `albumId=0` отвязывает альбом, в хранилище пишется null. Неизвестный id в непустом `singerIds` — 404 `No such singer`. `albumId` песни на отсутствующий альбом — 404 `No such album`. Исполнители песни не копируются с альбома. Удаление исполнителя, который ещё есть в списке альбома или песни, — 409 `Singer is in use`: id из списков сам не вычищается.

## Маршруты

| Метод | Путь | Доступ | Что делает |
|---|---|---|---|
| GET | `/api/albums/all` | открыт | Все альбомы из выбранного хранилища. У альбома есть `ownerId` и `singerIds`, поля `artistId` нет |
| GET | `/api/albums` | открыт | Один альбом, параметр `id` |
| POST | `/api/albums` | токен, активный пользователь | Новый альбом: `name` (до 20 символов), `year`, необязательный `singerIds`. Нет `singerIds` — пустой список. `ownerId` берётся из токена, поле из тела игнорируется. Ответ 201. Неизвестный исполнитель — 404 `No such singer` |
| PUT | `/api/albums` | токен, активный пользователь | Обновление по `id`. Валидатор проверяет `id` и, если поле пришло, `singerIds`. Пустые поля не затирают уже записанные, нет `singerIds` — список остаётся, пустой `singerIds` очищает его, `ownerId` не меняется. Нет альбома — 404, чужой — 403. Роль `admin` меняет чужой альбом |
| DELETE | `/api/albums` | токен, активный пользователь | Удаление по `id`, ответ 204. Песни остаются: у них `albumId` становится null, `singerIds` не меняются. Нет альбома — 404, чужой — 403. Роль `admin` удаляет чужой альбом |
| GET | `/api/songs/all` | открыт | Все песни. `albumId` — число или null, `singerIds` может быть пустым |
| GET | `/api/songs` | открыт | Одна песня, параметр `id`. Нет песни — 404 `No such song` |
| POST | `/api/songs` | токен, активный пользователь | `name` (до 80), необязательные `albumId` и `singerIds`. Нет `albumId` — песня без альбома. Нет `singerIds` — пустой список. `ownerId` из токена. Ответ 201. Нет альбома — 404 `No such album`, нет исполнителя — 404 `No such singer` |
| PUT | `/api/songs` | токен, активный пользователь | По `id`. Нет поля — не затирает. Пустой `singerIds` очищает список. `albumId=0` отвязывает альбом. Чужой — 403 `Not the song owner`, нет песни — 404. Роль `admin` меняет чужую песню |
| DELETE | `/api/songs` | токен, активный пользователь | Удаляет эту песню, её связи с исполнителями и файл песни, если он был, ответ 204. Чужой — 403. Роль `admin` удаляет чужую песню |
| POST | `/api/songs/file` | токен, активный пользователь | Один файл на песню: форма `id` и `file`. Владелец или `admin`. Повторная загрузка заменяет файл. Ответ 201: `songId`, `name`, `size`, `createdAt`, без `path`. Нет песни — 404, чужая — 403, нет файла — 400 |
| GET | `/api/songs/file` | токен (заголовок или `get_token`), активный пользователь | Скачивание, параметр `id`. Плеер может передать JWT как `get_token` вместо заголовка. `Content-Disposition: attachment`. Без `Range` — 200 и весь файл. Один `Range: bytes=start-end`, `bytes=start-` или `bytes=-suffix` — 206. Несколько диапазонов или битый диапазон — 416. Нет файла — 404. Нет или битый токен — 401, неактивный пользователь — 403 |
| GET | `/api/songs/stream` | токен (заголовок или `get_token`), активный пользователь | Тот же поток, `Content-Disposition: inline` и MIME файла. JWT так же в заголовке или `get_token`, пользователь должен быть активным |
| GET | `/api/singers/all` | открыт | Все исполнители общего каталога. Владельца нет |
| GET | `/api/singers` | открыт | Один исполнитель, параметр `id`. Нет исполнителя — 404 `No such singer` |
| POST | `/api/singers` | токен, активный пользователь | Новый исполнитель: `name` (до 80). Писать может любой активный пользователь. Ответ 201 |
| PUT | `/api/singers` | токен, активный пользователь | Обновление по `id`. Пустое `name` не затирает записанное. Нет исполнителя — 404 |
| DELETE | `/api/singers` | токен, активный пользователь | Удаление по `id`, ответ 204. Если id ещё есть в `singerIds` альбома или песни — 409 `Singer is in use`. Списки сами не чистятся |
| POST | `/api/auth/register` | открыт | `email` и `password` (от 4 до 72). Email сохраняется в нижнем регистре. Создаёт неактивного пользователя с ролью `user` и отправляет письмо со ссылкой. Сессию не создаёт. Ответ 201: объект пользователя, включая `role`. Email занят — 409 |
| POST | `/api/auth/login` | открыт | Вход по `email` и `password`. Ответ 200: `{ token, user }`. Токен — JWT, в хранилище токенов добавляются `jti` и `userId`, прежние токены пользователя остаются. Неверный email и неверный пароль — один и тот же 401 `Invalid email or password`. Пользователь не подтвердил почту — 403 `Need activate user` |
| GET | `/api/auth/activate` | открыт | Параметр `token` из письма. Делает пользователя активным и гасит токен подтверждения. Неизвестный токен — 404. После этого нужен login |
| POST | `/api/auth/logout` | токен, активный пользователь | Удаляет `jti` текущего JWT, ответ 204. Остальные токены пользователя живы |
| POST | `/api/auth/revoke` | токен, активный `admin` | В теле ровно одно из `userId` или `all=1`. Иначе 400 `Specify userId or all`. `userId` не целое — 400 `userId must be int`. Не-admin — 403. Нет пользователя — 404. `userId` удаляет его токены, `all=1` очищает хранилище токенов, ответ 204 |
| GET | `/api/users/all` | токен, активный пользователь | Все пользователи, без хеша пароля и токена подтверждения |
| GET | `/api/users` | токен, активный пользователь | Один пользователь, параметр `id`. Нет пользователя — 404 |
| GET | `/api/users/me` | токен, активный пользователь | Текущий пользователь |
| PUT | `/api/users/me` | токен, активный пользователь | Новый `email` и/или `password`. Пустые поля не затирают записанные. Email сохраняется в нижнем регистре. Чужой email — 409. Смена email снова делает пользователя неактивным, отправляет новое письмо и удаляет все его JWT. Смена пароля удаляет остальные JWT и оставляет текущий |
| DELETE | `/api/users/me` | токен, активный пользователь | Удаляет текущего пользователя и все его токены, ответ 204 |

В `users.txt` уже есть активный пользователь `demo`, почта `demo@hello-docker.loc`, пароль `secret`, его `id` равен 1, роль `admin`. Второй пользователь `mk@example.com` — роль `user`, пароль `12345`. Существующие альбомы записаны на владельца с `id` 1. Срок жизни JWT задаёт `JWT_TTL` (на стенде 86400 секунд). Секрет лежит в `api-server/.env`, в git его нет; образец имён — `.env.example`. Для HS256 секрет не короче 32 символов. Письмо уходит на Mailpit: хост, порт и отправитель задают `MAIL_HOST`, `MAIL_PORT` и `MAIL_FROM` в `api-server/.env`. Ссылка в письме ведёт на `http://hello-docker.loc/api/auth/activate?token=...`.

Пример: http://hello-docker.loc/api/albums/all

Справочник Scalar: http://hello-docker.loc/docs/ . Как его собрать, написано в [README.md](README.md).

## Зависимости

`api-server/composer.json` описывает PHP 8.5, PSR-4-префикс `App\` → `src/`, `netresearch/jsonmapper` для разбора тела запроса, `firebase/php-jwt` для подписи токена, `vlucas/phpdotenv` для чтения `api-server/.env`, `phpmailer/phpmailer` для отправки писем на Mailpit и PHPUnit 11 для тестов. В том же файле есть `guzzlehttp/guzzle`; код альбомов его не вызывает.

`composer.lock` собран под этот `composer.json`. После первого запуска контейнеров зависимости ставятся из каталога `docker`:

```bash
docker compose exec cm-api-server composer install
```

Каталог `vendor` в git не входит.

## Тесты

`api-server/tests/AlbumApiTest.php` проверяет контроллер альбомов (список, поиск, создание, обновление, удаление, отказ чужому владельцу, проход admin, `singerIds` и отвязку песен при удалении), правила `AlbumRequest`, пайплайн с `ValidatorMiddleware` и совпадение маршрутов. `SongApiTest.php` и `SingerApiTest.php` проверяют песни и исполнителей: пустой `singerIds`, песню без альбома, неизвестные id, `albumId=0`, 409 для занятого исполнителя и те же правила владельца, что у альбома. `AlbumsRepositoryTest.php`, `SongsRepositoryTest.php` и `SingersRepositoryTest.php` читают и пишут временный файл. `UsersRepositoryTest.php` и `TokenRepositoryTest.php` проверяют файлы пользователей и номеров `jti`. `AuthApiTest.php` и `UserApiTest.php` проверяют регистрацию без токена, вход, выход, отзыв, `me` и скрытие хеша. `AuthMiddlewareTest.php` проверяет отсутствие токена, битый и просроченный JWT, отсутствие строки, чужой `userId` в строке и пропуск запроса с живым токеном. `GetTokenMiddlewareTest.php` проверяет, что пустой `get_token` ничего не пишет, отсутствующий `Authorization` заполняется из `get_token`, а уже заданный заголовок не затирается. `ActiveUserMiddlewareTest.php` проверяет отказ неактивному пользователю и то, что роль берётся из записи пользователя. `RepositoryProviderTest.php` проверяет значения `REPOSITORY` и файловый провайдер. `MapperTest.php` проверяет camelCase в файле, snake_case в SQL и `active = 0` как `false`. SQL и Redis этими тестами не поднимаются.

В `phpunit.xml` набор тестов ищет файлы с суффиксом `Test.php`. Запуск, когда появится `vendor`:

```bash
docker compose exec cm-api-server vendor/bin/phpunit
```
