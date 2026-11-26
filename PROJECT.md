# mini-spotify

Учебный музыкальный сервис на PHP. Сейчас в нём свой небольшой HTTP-слой и API альбомов. Как поднять стенд (Nginx, PHP 8.5, MySQL, Redis, phpMyAdmin, Redis Commander, Mailpit), описано в [README.md](README.md).

## Что это за приложение

Сервер читает и пишет альбомы в текстовый файл `api-server/resources/input/albums.txt`. Это JSON-объект, не таблица MySQL. При каждой записи `DataUtils` кладёт рядом копию файла с суффиксом даты и времени.

Доменные классы (`Album`, `Artist`, `Song`, `Playlist`, `Genre`, `UserLogin`, `UserDisplay`) описывают модель сервиса. Запросы к API альбомов идут через `AlbumModel`, `AlbumsRepository` и `AlbumController`.

Точка входа — `api-server/index.php`. Корень сайта в Nginx — каталог `api-server`. Несуществующие пути Nginx отдаёт в `index.php`, поэтому запросы `/api/...` доходят до роутера.

Клиент по адресу http://hello-docker.loc/app/ — страница `api-client/index.html`. Каталог `examples` — отдельные примеры работы с MySQL, Redis и почтой, к API альбомов они не относятся.

## Как устроен запрос

1. `RequestUtils` берёт метод, путь и параметры: GET из query, POST из тела формы, PUT и DELETE из тела `application/x-www-form-urlencoded`.
2. `Router` ищет маршрут с тем же методом и путём.
3. По сигнатуре метода контроллера выбирается класс запроса. Если аргументов нет, используется `EmptyRequest`.
4. `ValidatorMiddleware` прогоняет правила `Request::rules()`: `required`, `int`, `max:N`.
5. Контроллер возвращает `Response` со HTTP-статусом и телом. Успешный ответ — само тело в JSON (`Content-Type: application/json`). Ошибка валидации — статус 400 и объект сообщений по полям. Ненайденный альбом и неизвестный путь — статус 404 и JSON `{ "message": "..." }`. Удаление отдаёт 204 без тела.

`AlbumRequest` собирает `AlbumModel` через `netresearch/jsonmapper`.

## Маршруты

| Метод | Путь | Что делает |
|---|---|---|
| GET | `/api/albums/all` | Все альбомы из файла |
| GET | `/api/albums` | Один альбом, параметр `id` |
| POST | `/api/albums` | Новый альбом: `name` (до 20 символов), `artistId`, `year`. Ответ 201 и созданный альбом, `id` назначает сервер |
| PUT | `/api/albums` | Обновление по `id`. Пустые поля не затирают уже записанные. Если `id` нет — 404 |
| DELETE | `/api/albums` | Удаление по `id`, ответ 204. Если `id` нет — 404 |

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

`api-server/tests/AlbumApiTest.php` проверяет контроллер альбомов (список, поиск, создание, обновление, удаление), правила `AlbumRequest`, пайплайн с `ValidatorMiddleware` и совпадение маршрутов. `AlbumsRepositoryTest.php` читает и пишет временный файл: следующий id, поля со значением `null` при обновлении и удаление.

В `phpunit.xml` набор тестов ищет файлы с суффиксом `Test.php`. Запуск, когда появится `vendor`:

```bash
docker compose exec cm-api-server vendor/bin/phpunit
```
