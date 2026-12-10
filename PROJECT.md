# mini-spotify

Учебный музыкальный сервис на PHP. Сейчас в нём свой небольшой HTTP-слой и API альбомов, регистрации и пользователей. Как поднять стенд (Nginx, PHP 8.5, MySQL, Redis, phpMyAdmin, Redis Commander, Mailpit), описано в [README.md](README.md).

## Что это за приложение

Сервер читает и пишет данные через репозитории за интерфейсами `IAlbumsRepository`, `IUsersRepository` и `ITokenRepository`. Какое хранилище собрать, решает `REPOSITORY` в `api-server/.env`: `file`, `sql` или `redis`. Класс `RepositoryType` по этому значению отдаёт провайдер, провайдер — три репозитория. Файлы лежат в `api-server/resources/input` (`albums.txt`, `users.txt`, `tokens.txt`). При каждой записи файла `DataUtils` кладёт рядом копию с суффиксом даты и времени и подменяет файл через временный файл и `rename`. SQL — таблицы `albums`, `users` и `tokens` в MySQL `cm_api_server`. Redis — три ключа `mini-spotify:albums`, `mini-spotify:users` и `mini-spotify:tokens` с тем же JSON, что и файлы. Данные трёх хранилищ не общие.

Тестовый набор заливает консольный сидер. Из каталога `docker`: `docker compose exec cm-api-server php db/seed.php`. Он читает `REPOSITORY`, очищает только это хранилище и записывает двух пользователей и четыре альбома. Токены остаются пустыми. После смены `REPOSITORY` сидер запускают снова.

Контроллеры не вызывают репозитории: между ними стоят `AlbumService`, `AuthService`, `UserService` и `TokenService`. `TokenService::fromEnv` читает `JWT_SECRET` и `JWT_TTL` после загрузки `.env`. Регистрация, вход и карточка пользователя идут через `AuthController` и `UserController`.

Точка входа — `api-server/index.php`. Корень сайта в Nginx — каталог `api-server`. Несуществующие пути Nginx отдаёт в `index.php`, поэтому запросы `/api/...` доходят до роутера.

Клиент по адресу http://hello-docker.loc/app/ — страница `api-client/index.html`. Каталог `examples` — отдельные примеры работы с MySQL, Redis и почтой, к API они не относятся.

## Как устроен запрос

1. `RequestUtils` берёт метод, путь и параметры: GET из query, POST из тела формы, PUT и DELETE из тела `application/x-www-form-urlencoded`.
2. `Router` ищет маршрут с тем же методом и путём.
3. По сигнатуре метода контроллера выбирается класс запроса. Если аргументов нет, используется `EmptyRequest`.
4. `with()` на маршруте задаёт список классов мидлварей. `app.php` по этому списку берёт готовые объекты из карты. Сейчас в карте `AuthMiddleware` и `ActiveUserMiddleware`. Авторизация читает заголовок `Authorization: Bearer <jwt>`. JWT подписан HS256, в claims лежат `userId`, `role`, `jti`, `iat`, `exp`. Секрет и срок жизни — `JWT_SECRET` и `JWT_TTL` из env. Подпись проверяется библиотекой `firebase/php-jwt`. Дальше `jti` ищется в хранилище токенов выбранного `REPOSITORY` (файл `tokens.txt`, таблица `tokens` или ключ `mini-spotify:tokens`): записи нет или её `userId` не равен claim — статус 401 и `{ "message": "Unauthorized" }`. То же для битой подписи, истёкшего `exp` и для случая, когда пользователя с этим `userId` уже нет. Роль для прав берётся не из токена, а из записи пользователя: `ActiveUserMiddleware` пишет её в запрос. Если пользователь ещё не подтвердил email, этот мидлварь отвечает 403 и `{ "message": "Need activate user" }`, контроллер не вызывается. Неизвестное имя в списке останавливает запрос исключением.
5. `ValidatorMiddleware` прогоняет правила `Request::rules()`: `required`, `int`, `email`, `min:N`, `max:N`. Отсутствующее необязательное поле правила длины и `email` пропускают.
6. Контроллер возвращает `Response` со HTTP-статусом и телом. Успешный ответ — само тело в JSON (`Content-Type: application/json`). Ошибка валидации — статус 400 и объект сообщений по полям. Ненайденный альбом, пользователь и неизвестный путь — статус 404 и JSON `{ "message": "..." }`. Чужой альбом при изменении или удалении — 403. Занятый email — 409. Удаление отдаёт 204 без тела. Пароль в хранилище пишется как хеш (`passwordHash` в файле и Redis, колонка `password_hash` в SQL), в ответах его нет. Email при регистрации и смене приводится к нижнему регистру.

`AlbumRequest` собирает `AlbumDto` через `netresearch/jsonmapper`.

## Маршруты

| Метод | Путь | Доступ | Что делает |
|---|---|---|---|
| GET | `/api/albums/all` | открыт | Все альбомы из выбранного хранилища. У альбома есть `ownerId` |
| GET | `/api/albums` | открыт | Один альбом, параметр `id` |
| POST | `/api/albums` | токен, активный пользователь | Новый альбом: `name` (до 20 символов), `artistId`, `year`. `ownerId` берётся из токена, поле из тела игнорируется. Ответ 201 |
| PUT | `/api/albums` | токен, активный пользователь | Обновление по `id`. Валидатор проверяет только `id`. Пустые поля не затирают уже записанные, `ownerId` не меняется. Нет альбома — 404, чужой — 403. Роль `admin` меняет чужой альбом |
| DELETE | `/api/albums` | токен, активный пользователь | Удаление по `id`, ответ 204. Нет альбома — 404, чужой — 403. Роль `admin` удаляет чужой альбом |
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

`api-server/tests/AlbumApiTest.php` проверяет контроллер альбомов (список, поиск, создание, обновление, удаление, отказ чужому владельцу, проход admin), правила `AlbumRequest`, пайплайн с `ValidatorMiddleware` и совпадение маршрутов. `AlbumsRepositoryTest.php` читает и пишет временный файл: следующий id, поля со значением `null` при обновлении, сохранность `ownerId` и удаление. `UsersRepositoryTest.php` и `TokenRepositoryTest.php` проверяют файлы пользователей и номеров `jti`. `AuthApiTest.php` и `UserApiTest.php` проверяют регистрацию без токена, вход, выход, отзыв, `me` и скрытие хеша. `AuthMiddlewareTest.php` проверяет отсутствие токена, битый и просроченный JWT, отсутствие строки, чужой `userId` в строке и пропуск запроса с живым токеном. `ActiveUserMiddlewareTest.php` проверяет отказ неактивному пользователю и то, что роль берётся из записи пользователя. `RepositoryProviderTest.php` проверяет значения `REPOSITORY` и файловый провайдер. `MapperTest.php` проверяет camelCase в файле, snake_case в SQL и `active = 0` как `false`.

В `phpunit.xml` набор тестов ищет файлы с суффиксом `Test.php`. Запуск, когда появится `vendor`:

```bash
docker compose exec cm-api-server vendor/bin/phpunit
```
