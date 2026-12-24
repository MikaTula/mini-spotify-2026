# mini-spotify-client

Angular-клиент учебного музыкального сервиса mini-spotify. Работает на одном домене с API
(`http://hello-docker.loc/api`) и раздаётся nginx по адресу <http://hello-docker.loc/app/>.

Пошаговое руководство — как проект создавался и как устроен каждый шаг:
**<http://hello-docker.loc/examples/angular/>** (исходники страниц лежат в `examples/angular/`).

## Быстрый старт

```bash
cd api-client
npm ci          # зависимости по package-lock.json (нужен Node.js 22+)
npm run build   # сборка в api-client/dist
npm run format  # (по желанию) форматирование src/ через Prettier
```

Шрифт Roboto и иконки Material Icons подключаются в `src/index.html` с Google Fonts, поэтому
при первом открытии нужен интернет. На стенде без сети иконки будут показаны текстом (`play_arrow`
и т.п.) — тогда положите шрифты в `public/` и поправьте ссылки в `index.html`.

После сборки откройте <http://hello-docker.loc/app/>. Dev-сервер (`ng serve`) и прокси не используются:
nginx из `docker/images/nginx/hosts/hello-docker.loc.conf` раздаёт `api-client/dist` и отдаёт
`index.html` на любые SPA-маршруты (`try_files ... /app/index.html`).

Демо-пользователь: `demo@hello-docker.loc` / `secret` (роль `admin`).
Письма регистрации перехватывает Mailpit: <http://127.0.0.1:8025>.

## Структура

```
src/
├── index.html            точка входа SPA, шрифты Roboto и Material Icons
├── main.ts               bootstrapApplication(App, appConfig)
├── styles.scss           тема Angular Material (тёмная, зелёная) + общие классы
└── app/
    ├── app.ts|html|scss  каркас: тулбар, навигация, <router-outlet>
    ├── app.config.ts     provideRouter, provideHttpClient(withInterceptors([authInterceptor, errorInterceptor]))
    ├── app.routes.ts     маршруты: login/register (guestGuard), albums/songs/singers (authGuard), 404
    ├── core/
    │   ├── api/          models.ts, api.service.ts (все запросы к API), api-error.ts,
    │   │                 error.interceptor.ts (ошибки 4xx/5xx -> розовая плашка внизу)
    │   ├── auth/         auth.store.ts (signals + localStorage), auth.interceptor.ts, auth.guard.ts
    │   ├── validation.ts     валидаторы форм и тексты ошибок 1-в-1 как на бэкенде
    │   └── notify.service.ts  snackbar-сообщения (success / error)
    └── features/
        ├── auth/         вход и регистрация
        ├── albums/       список альбомов + диалог формы
        ├── songs/        список песен + диалог формы + загрузка файла + плеер
        ├── singers/      список исполнителей + диалог формы
        └── not-found/    страница 404
```

Старый статический плеер на Plyr лежит в `legacy/index.html` и доступен по <http://hello-docker.loc/app/legacy/>.

## Особенности, о которых стоит помнить

- **Тело запросов — форма, а не JSON**: PHP-сервер читает `application/x-www-form-urlencoded`. `ApiService`
  передаёт `HttpParams`; `singerIds` склеивается через запятую, `DELETE` шлёт `id` в `body`.
- **Песня без альбома**: при создании (`POST`) поле `albumId` не отправляется, при изменении (`PUT`)
  отправляется `albumId=0` — команда «отвязать альбом».
- **Плеер**: `<audio>` не умеет слать заголовок `Authorization`, поэтому поток берётся по адресу
  `/api/songs/stream?id=...&get_token=<jwt>` — серверный `GetTokenMiddleware` превращает `get_token` в `Bearer`.
  Компромисс: такой URL с токеном может попасть в логи сервера и историю. Запуск воспроизведения делает
  сам компонент (`play()` + `afterRenderEffect`): атрибута `autoplay` мало — после ручной паузы браузер
  не запускает следующий трек сам.
- **Сессия**: токен и пользователь лежат в `localStorage` (учебный компромисс: при XSS токен доступен JS;
  в реальном приложении его чаще прячут в httpOnly-cookie). При старте приложения `App` вызывает
  `GET /api/users/me`, чтобы проверить сохранённый токен; 401 очищает сессию и уводит на `/login`.
- **Возврат после входа**: `authGuard` добавляет в адрес `/login?returnUrl=...` исходный маршрут,
  и после успешного входа пользователь возвращается туда (только внутренние пути вида `/songs`).
- **Права**: кнопки правки видны владельцу записи или `admin` (`AuthStore.canEdit`), но настоящая проверка — на сервере.
- **Ошибки API**: `errorInterceptor` показывает ответ 4xx/5xx и обрыв связи розовой плашкой внизу
  (снекбар Material с классом `error-snackbar`; цвета — токены темы `--mat-sys-error` / `--mat-sys-on-error`).
  Исключения: 400 с `fieldErrors` плашкой не дублируется (диалог показывает текст под полем), а ошибка
  `POST /api/auth/logout` не показывается вообще — сессию всё равно чистим локально.
- **Валидация форм**: `core/validation.ts` повторяет правила `api-server/src/Http/Request.php` (`required`, `email`,
  `min`/`max` в байтах как PHP `strlen`, `int`, `ids`) и его тексты ошибок; на 400 с `fieldErrors` текст показывается
  под полем. Для имён (`имя альбома`, песни, исполнителя) используется `validators.name(N)`: он проверяет
  значение после `trim()` — ровно то, что уходит на сервер, поэтому имя из одних пробелов не пройдёт,
  а хвостовые пробелы не считаются в длину. У полей нет `maxlength` — ограничение задаёт валидатор в байтах.
- **Регистрация**: пользователь создаётся неактивным; активация — по ссылке из письма в Mailpit, после неё нужен вход.
