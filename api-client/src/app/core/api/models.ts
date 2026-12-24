/**
 * Модели (интерфейсы TypeScript) под ответы API.
 * Описание полей взято из api-docs/public/openapi.yaml.
 * Важно: в JSON с сервера у альбома и песни поле называется singerIds (массив id) —
 * именно так, как описано в документации API.
 */

/** Альбом. Поля artistId у сервера нет: исполнители лежат в singerIds. */
export interface Album {
  id: number;
  name: string;
  year: number;
  ownerId: number;
  singerIds: number[];
}

/** Что отправляем на сервер при создании/изменении альбома. */
export interface AlbumPayload {
  name: string;
  year: number;
  singerIds: number[];
}

/** Песня. albumId может быть null — песня без альбома. */
export interface Song {
  id: number;
  name: string;
  albumId: number | null;
  ownerId: number;
  singerIds: number[];
}

/** Данные формы песни. */
export interface SongPayload {
  name: string;
  albumId: number | null;
  singerIds: number[];
}

/** Исполнитель. Владельца у исполнителя нет — он общий для каталога. */
export interface Singer {
  id: number;
  name: string;
}

/** Пользователь. Пароля и хеша в ответах нет. */
export interface User {
  id: number;
  email: string;
  active: boolean;
  role: string;
}

/** Ответ POST /api/auth/login. */
export interface AuthSession {
  token: string;
  user: User;
}

/** Ответ POST /api/songs/file — информация о загруженном файле. */
export interface SongFile {
  songId: number;
  name: string;
  size: number;
  createdAt: string;
}

/**
 * Ответ сервера при ошибке в удобном для фронта виде.
 * message — общий текст ошибки ({ "message": "No such album" }),
 * fieldErrors — ошибки валидации по полям ({ "name": "...", "year": "..." }).
 */
export interface ApiError {
  status: number;
  message: string;
  fieldErrors: Record<string, string> | null;
}
