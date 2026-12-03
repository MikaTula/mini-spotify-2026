# mini-spotify

Учебный музыкальный сервис на PHP. Сейчас в нём свой небольшой HTTP-слой и API альбомов. Как поднять стенд (Nginx, PHP 8.5, MySQL, Redis, phpMyAdmin, Redis Commander, Mailpit), описано в [README.md](README.md).

## Что это за приложение

Сервер читает и пишет данные в текстовые файлы каталога `api-server/resources/input`: альбомы в `albums.txt`, пользователей в `users.txt`, сессии в `sessions.txt`. Это JSON, не таблицы MySQL. Репозитории спрятаны за интерфейсами `IAlbumsRepository`, `IUsersRepository` и `ISessionsRepository`, файловые классы — текущая реализация. При каждой записи `DataUtils` кладёт рядом копию файла с суффиксом даты и времени.

Доменные классы (`Album`, `Artist`, `Song`, `Playlist`, `Genre`, `UserLogin`, `UserDisplay`) описывают модель сервиса. Запросы к API альбомов идут через `AlbumModel`, `AlbumsRepository` и `AlbumController`. Регистрация, вход и карточка пользователя идут через `AuthController` и `UserController`.

Точка входа — `api-server/index.php`. Корень сайта в Nginx — каталог `api-server`. Несуществующие пути Nginx отдаёт в `index.php`, поэтому запросы `/api/...` доходят до роутера.

Клиент по адресу http://hello-docker.loc/app/ — страница `api-client/index.html`. Каталог `examples` — отдельные примеры работы с MySQL, Redis и почтой, к API альбомов они не относятся.

## Как устроен запрос

1. `RequestUtils` берёт метод, путь и параметры: GET из query, POST из тела формы, PUT и DELETE из тела `application/x-www-form-urlencoded`.
2. `Router` ищет маршрут с тем же методом и путём.
3. По сигнатуре метода контроллера выбирается класс запроса. Если аргументов нет, используется `EmptyRequest`.
4. `with()` на маршруте задаёт список классов мидлварей. `app.php` по этому списку берёт готовые объекты из карты. Сейчас в карте `AuthMiddleware` и `ActiveUserMiddleware`. Авторизация читает заголовок `Authorization: Bearer <token>`, ищет токен в файле сессий и записывает `userId` в запрос. Нет заголовка или токен неизвестен — статус 401 и `{ "message": "Unauthorized" }`. Если пользователь ещё не подтвердил email, следующий мидлварь отвечает 403 и `{ "message": "Need activate user" }`, контроллер не вызывается. Неизвестное имя в списке останавливает запрос исключением.
5. `ValidatorMiddleware` прогоняет правила `Request::rules()`: `required`, `int`, `min:N`, `max:N`. Отсутствующее необязательное поле правила длины пропускают.
6. Контроллер возвращает `Response` со HTTP-статусом и телом. Успешный ответ — само тело в JSON (`Content-Type: application/json`). Ошибка валидации — статус 400 и объект сообщений по полям. Ненайденный альбом, пользователь и неизвестный путь — статус 404 и JSON `{ "message": "..." }`. Чужой альбом при изменении или удалении — 403. Занятый логин — 409. Удаление отдаёт 204 без тела. Пароль в файл пишется как `password_hash`, в ответах его нет.

`AlbumRequest` собирает `AlbumModel` через `netresearch/jsonmapper`.

## Маршруты

| Метод | Путь | Доступ | Что делает |
|---|---|---|---|
| GET | `/api/albums/all` | открыт | Все альбомы из файла. У альбома есть `ownerId` |
| GET | `/api/albums` | открыт | Один альбом, параметр `id` |
| POST | `/api/albums` | токен, активный пользователь | Новый альбом: `name` (до 20 символов), `artistId`, `year`. `ownerId` берётся из токена, поле из тела игнорируется. Ответ 201 |
| PUT | `/api/albums` | токен, активный пользователь | Обновление по `id`. Пустые поля не затирают уже записанные, `ownerId` не меняется. Нет альбома — 404, чужой — 403 |
| DELETE | `/api/albums` | токен, активный пользователь | Удаление по `id`, ответ 204. Нет альбома — 404, чужой — 403 |
| POST | `/api/auth/register` | открыт | `email` и `password` (от 4 до 72). Создаёт неактивного пользователя, сессию и отправляет письмо со ссылкой. Ответ 201: `{ token, user }`. Email занят — 409 |
| POST | `/api/auth/login` | открыт | Вход по `email` и `password`. Ответ 200: `{ token, user }`. Неверный email и неверный пароль — один и тот же 401 `Invalid email or password`. Пользователь не подтвердил почту — 403 `Need activate user` |
| GET | `/api/auth/activate` | открыт | Параметр `token` из письма. Делает пользователя активным и гасит токен. Неизвестный токен — 404 |
| POST | `/api/auth/logout` | токен, активный пользователь | Удаляет текущий токен, ответ 204 |
| GET | `/api/users/all` | токен, активный пользователь | Все пользователи, без хеша пароля и токена подтверждения |
| GET | `/api/users` | токен, активный пользователь | Один пользователь, параметр `id`. Нет пользователя — 404 |
| GET | `/api/users/me` | токен, активный пользователь | Текущий пользователь |
| PUT | `/api/users/me` | токен, активный пользователь | Новый `email` и/или `password`. Пустые поля не затирают записанные. Чужой email — 409. Смена email снова делает пользователя неактивным и отправляет новое письмо |
| DELETE | `/api/users/me` | токен, активный пользователь | Удаляет текущего пользователя и все его токены, ответ 204 |

В `users.txt` уже есть активный пользователь `demo`, почта `demo@hello-docker.loc`, пароль `secret`, его `id` равен 1. Существующие альбомы записаны на этого владельца. Срок жизни токена не ограничен. Письмо уходит на Mailpit (`cm-mailpit:1025`). Ссылка в письме ведёт на `http://hello-docker.loc/api/auth/activate?token=...`.

Пример: http://hello-docker.loc/api/albums/all

Справочник Scalar: http://hello-docker.loc/docs/ . Как его собрать, написано в [README.md](README.md).

## Зависимости

`api-server/composer.json` описывает PHP 8.5, PSR-4-префикс `App\` → `src/`, `netresearch/jsonmapper` для разбора тела запроса и PHPUnit 11 для тестов. В том же файле есть `chrome-php/chrome` и `guzzlehttp/guzzle`; код альбомов их не вызывает.

`composer.lock` собран под этот `composer.json`. После первого запуска контейнеров зависимости ставятся из каталога `docker`:

```bash
docker compose exec cm-api-server composer install
```

Каталог `vendor` в git не входит.

## Тесты

`api-server/tests/AlbumApiTest.php` проверяет контроллер альбомов (список, поиск, создание, обновление, удаление, отказ чужому владельцу), правила `AlbumRequest`, пайплайн с `ValidatorMiddleware` и совпадение маршрутов. `AlbumsRepositoryTest.php` читает и пишет временный файл: следующий id, поля со значением `null` при обновлении, сохранность `ownerId` и удаление. `UsersRepositoryTest.php` и `SessionsRepositoryTest.php` проверяют файлы пользователей и токенов. `AuthApiTest.php` и `UserApiTest.php` проверяют регистрацию, вход, выход, `me` и скрытие хеша. `AuthMiddlewareTest.php` проверяет отсутствие токена, неизвестный токен и пропуск запроса с верным токеном.

В `phpunit.xml` набор тестов ищет файлы с суффиксом `Test.php`. Запуск, когда появится `vendor`:

```bash
docker compose exec cm-api-server vendor/bin/phpunit
```
