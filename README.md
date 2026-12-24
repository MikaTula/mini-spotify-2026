# docker-php-mysql-nginx

Локальное окружение для PHP-проекта: Nginx, PHP-FPM, MySQL, Redis и служебные контейнеры. Исходники лежат на хосте и монтируются в контейнеры, отдельно публиковать код не нужно.

Команды ниже запускаются из каталога `docker`.

## Состав

| Сервис | Контейнер | Образ | Назначение |
|---|---|---|---|
| `cm-gateway` | `mini-spotify-cm-gateway-1` | Nginx 1.30.7 | Принимает HTTP и отдаёт PHP в FPM |
| `cm-api-server` | `mini-spotify-cm-api-server-1` | PHP 8.5.13-FPM | Код из `api-server` |
| `cm-database` | `mini-spotify-cm-database-1` | MySQL 9.7.4 | База `cm_api_server` |
| `cm-redis` | `mini-spotify-cm-redis-1` | Redis 8.10.3 | Хранилище репозитория и счётчики примеров |
| `cm-phpmyadmin` | `mini-spotify-cm-phpmyadmin-1` | phpMyAdmin 5.2.3 | Веб-интерфейс MySQL |
| `cm-redis-commander` | `mini-spotify-cm-redis-commander-1` | Redis Commander 0.9.1 | Веб-интерфейс Redis, образ с GHCR |
| `cm-mailpit` | `mini-spotify-cm-mailpit-1` | Mailpit 1.34.0 | Перехватывает исходящую почту |
| `cm-clear-log` | `mini-spotify-cm-clear-log-1` | Alpine 3.22 | При каждом запуске стека удаляет файлы логов |

Проект Compose называется `mini-spotify`. Сеть Docker — `mini-spotify_cm-network`. Внутри неё сервисы видят друг друга по имени сервиса: `cm-api-server`, `cm-database`, `cm-redis`, `cm-mailpit`.

В образ PHP установлены Composer 2.9, расширения `gd`, `mysqli`, `pdo_mysql`, `redis`, `zip` и Xdebug. `openssl`, `curl`, `mbstring` и `fileinfo` уже есть в официальном образе. OPcache выключен, чтобы правки PHP-файлов были видны сразу.

`cm-api-server` и phpMyAdmin стартуют после того, как MySQL ответит на `mysqladmin ping`.

## Установка

Нужны Docker, Docker Compose v2 и Node.js 22. Команды Docker запускаются из каталога `docker`.

Поднять стек:

```bash
docker compose up -d --build
```

Зависимости PHP, после сборки образа:

```bash
docker compose exec cm-api-server composer install
```

Справочник API. Каталог `api-docs/dist` в git не входит. Из каталога `api-docs`:

```bash
npm ci
npm run build
```

`npm ci` ставит `@scalar/api-reference` и Vite по `package-lock.json`. `npm run build` пишет статику в `api-docs/dist`. Если шлюз уже был запущен до появления этого тома, из каталога `docker` один раз выполните `docker compose up -d cm-gateway`. Дальше новые файлы в `dist` видны сразу. Правки `public/openapi.yaml` или `src/main.js` попадают на сайт после повторного `npm run build`.

Клиент Angular. Каталог `api-client/dist` в git не входит, нужен Node.js 22+. Из каталога `api-client`:

```bash
npm ci
npm run build
```

`npm ci` ставит Angular и Angular Material по `package-lock.json`, `npm run build` собирает клиент в `api-client/dist` с `baseHref /app/`. Nginx уже смотрит в этот каталог, перезапускать его после сборки не нужно. Dev-сервер и прокси не используются: клиент проверяется в браузере на http://hello-docker.loc/app/. Пошаговое руководство — http://hello-docker.loc/examples/angular/ .

В файл `C:\Windows\System32\drivers\etc\hosts` добавьте строку (на Linux и macOS это `/etc/hosts`):

```
127.0.0.1 hello-docker.loc
```

Адреса страниц собраны ниже и на http://hello-docker.loc/examples/readme.php .

## Первый запуск

Сайт: http://hello-docker.loc/ — фронт-контроллер API (`api-server/index.php`): альбомы, регистрация и пользователи. Что умеет приложение, описано в [PROJECT.md](PROJECT.md).

Корень сайта — каталог `api-server`. Клиент на Angular собирается из каталога `api-client` командой `npm run build` в `api-client/dist`; Nginx раздаёт его по http://hello-docker.loc/app/. Маршруты SPA (`/app/albums`, `/app/songs` и т.д.) Nginx отдаёт через `try_files ... /app/index.html`. Старый статический плеер на Plyr перенесён в `api-client/legacy/index.html` и доступен по http://hello-docker.loc/app/legacy/. Как собирался Angular-клиент и настраивался Nginx, пошагово описано в учебнике: http://hello-docker.loc/examples/angular/ (файлы в `examples/angular/`).

Демонстрация MySQL, SQL и Redis: http://hello-docker.loc/examples/ . Та же справка в браузере: http://hello-docker.loc/examples/readme.php . Файлы лежат в каталоге `examples` и смонтированы в Nginx и PHP как `/var/www/examples`.

Справочник API: http://hello-docker.loc/docs/ . Для черновика спецификации из каталога `api-docs` можно запустить `npm run dev`: страница откроется на Vite, запросы `/api` проксируются на `http://hello-docker.loc`.

Остановить стек:

```bash
docker compose stop
```

Остановить и удалить контейнеры, не трогая данные базы и Redis:

```bash
docker compose down
```

## Адреса

Порт сайта `80` открыт на всех интерфейсах. Остальные веб-интерфейсы слушаются только на `127.0.0.1`.

| Что | Адрес |
|---|---|
| Сайт | http://hello-docker.loc/ |
| Клиент (Angular) | http://hello-docker.loc/app/ |
| Старый плеер | http://hello-docker.loc/app/legacy/ |
| Учебник по Angular | http://hello-docker.loc/examples/angular/ |
| Примеры | http://hello-docker.loc/examples/ |
| Справка | http://hello-docker.loc/examples/readme.php |
| Документация API | http://hello-docker.loc/docs/ |
| Список альбомов | http://hello-docker.loc/api/albums/all |
| phpMyAdmin | http://127.0.0.1:8081/ |
| Redis Commander | http://127.0.0.1:8082/ |
| Mailpit | http://127.0.0.1:8025/ |

PHP из контейнера отправляет почту на `cm-mailpit:1025`. С хоста SMTP Mailpit доступен как `127.0.0.1:1025`.

MySQL и Redis на хост не проброшены. Из PHP к ним подключаются так:

- MySQL: хост `cm-database`, порт `3306`, база `cm_api_server`, пользователь `cm_db_user`, пароль `secret`
- Redis: хост `cm-redis`, порт `6379`, без пароля

У пользователя `root` в MySQL пароль пустой. Это только для локального стенда. В phpMyAdmin сервер уже указан (`cm-database`), вход — пользователь `root` с пустым паролем.

## Каталоги

| Путь на хосте | Куда смонтирован |
|---|---|
| `api-server` | `/var/www/api-server` в Nginx и PHP |
| `api-client` | `/var/www/api-client` в Nginx |
| `examples` | `/var/www/examples` в Nginx и PHP |
| `api-docs/dist` | `/var/www/api-docs` в Nginx |
| `logs/nginx` | журналы Nginx |
| `logs/api-server` | журнал PHP `error.log` |
| volume `mini-spotify_db-mysql` | данные MySQL |
| volume `mini-spotify_redis` | данные Redis |

Конфиг виртуального хоста: `docker/images/nginx/hosts/hello-docker.loc.conf`. Он смонтирован в контейнер, после правки достаточно перезапустить шлюз:

```bash
docker compose restart cm-gateway
```

Настройки PHP: `docker/images/api-server/custom.ini`. Xdebug: `docker/images/api-server/docker-php-ext-xdebug.ini`. Эти файлы попадают в образ при сборке, поэтому после их изменения образ API нужно пересобрать:

```bash
docker compose up -d --build cm-api-server
```

## Xdebug

Xdebug включён в режиме `debug` и стартует по триггеру, а не на каждый запрос. IDE слушает порт `9003`. В браузере нужен параметр или расширение, которое отправляет cookie `XDEBUG_TRIGGER`. Адрес IDE из контейнера — `host.docker.internal`.

## Composer

Зависимости описаны в `api-server/composer.json`: PHP 8.5, `firebase/php-jwt` 7, `vlucas/phpdotenv` 5, `phpmailer/phpmailer` 7, `netresearch/jsonmapper` 4, Guzzle 7. В require-dev — PHPUnit 11 и `friendsofphp/php-cs-fixer` 3. `composer.lock` с этим файлом совпадает. Composer стоит в контейнере API, каталог `api-server` смонтирован как рабочий. После первой сборки образа пакеты ставятся так:

```bash
docker compose exec cm-api-server composer install
```

## PHP CS Fixer

Стиль PHP в каталоге `api-server` задаёт `friendsofphp/php-cs-fixer`. Правила `@PER-CS` лежат в `api-server/.php-cs-fixer.dist.php`. Тело файла сдвинуто на 4 пробела: строка `<?php` остаётся у левого края, `declare` и остальной код начинаются с отступа. Пакет ставится вместе с остальными зависимостями. Из каталога `api-server`:

```bash
composer format
composer format:check
```

`format` переписывает файлы. `format:check` только проверяет и завершается с ошибкой, если стиль разъехался. Каталоги `examples` и `api-docs` эта проверка не смотрит.

PhpStorm и VS Code вызывают тот же бинарник и тот же конфиг.

### PhpStorm

`Ctrl+Alt+S` → PHP | Quality Tools. В блоке External formatter выберите PHP CS Fixer. Отдельного пункта Run PHP CS Fixer в Tools | Actions on Save нет: при сохранении инструмент вызывает галочка Reformat code.

На странице PHP | Quality Tools | PHP CS Fixer:

- Configuration — интерпретатор PHP 8.5, путь `api-server/vendor/bin/php-cs-fixer`. Если интерпретатор — контейнер, путь `/var/www/api-server/vendor/bin/php-cs-fixer`.
- Ruleset — Custom, файл `api-server/.php-cs-fixer.dist.php`. Сам PhpStorm ищет конфиг в корне проекта и его не находит: файл лежит в `api-server`. Пока Ruleset не Custom, IDE берёт встроенный набор вроде PSR12, без сдвига на 4 пробела.
- Run mode — On the fly подсвечивает замечания. Запись файла это не переписывает.

Editor | Inspections | PHP | Quality Tools | PHP CS Fixer validation — включено. Исправление отмеченного места — `Alt+Enter`, пункт PHP CS Fixer: fix the whole file.

Tools | Actions on Save | Reformat code — включено. Это и есть запуск php-cs-fixer при сохранении.

Advanced Settings, блок PHP: галочка Run built-in formatter before external formatter снята. Если она включена, PhpStorm сначала применяет свой стиль и прижимает файл к левому краю, затем php-cs-fixer добавляет 4 пробела.

### VS Code

Расширение `junstyle.php-cs-fixer`. В `settings.json` укажите бинарник из `vendor`. Phar, встроенный в расширение, для PHP 8.5 не подходит.

```json
{
  "php-cs-fixer.executablePathWindows": "${workspaceFolder}/api-server/vendor/bin/php-cs-fixer.bat",
  "php-cs-fixer.config": "${workspaceFolder}/api-server/.php-cs-fixer.dist.php",
  "php-cs-fixer.rules": "",
  "php-cs-fixer.onsave": true,
  "[php]": {
    "editor.defaultFormatter": "junstyle.php-cs-fixer"
  }
}
```

Пустой `php-cs-fixer.rules` нужен, чтобы расширение читало `.php-cs-fixer.dist.php`. Со значением по умолчанию `@PSR12` оно передаёт `--rules` и конфиг проекта пропускает.

При сохранении расширение переписывает файл. Отдельную подсветку стиля оно не показывает. Проверка без записи — `composer format:check`. Команда палитры `php-cs-fixer: fix this file` делает то же, что сохранение.

`${workspaceFolder}` — первый корень окна. Если открыт не каталог репозитория, подставьте полный путь к `php-cs-fixer.bat` и к `.php-cs-fixer.dist.php`. Cursor читает те же настройки.

## Логи

`cm-clear-log` входит в обычный `docker compose up`. Контейнер один раз удаляет `logs/api-server/error.log`, `logs/nginx/error.log` и `logs/nginx/access.log` и завершается. При следующем `up` Compose запускает его снова, и логи стираются заново.

## Полный сброс

`docker/reinit.ps1` останавливает контейнеры, если они запущены, удаляет их вместе с томами MySQL и Redis, стирает файлы в `logs` и снова поднимает стек в фоне со сборкой образов. Код в `api-server` и `api-client` не трогает.

Из каталога `docker`:

```powershell
.\reinit.ps1
```

Это тот же сценарий, что нужен после смены мажорной версии MySQL: старый каталог данных в volume несовместим с новым сервером. Если данные базы ещё нужны, сделайте дамп до запуска скрипта.
