import { inject, Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import {
  Album,
  AlbumPayload,
  AuthSession,
  Singer,
  Song,
  SongFile,
  SongPayload,
  User,
} from './models';

/**
 * Единственный сервис, который ходит в API.
 * Компоненты не вызывают HttpClient напрямую — они просят данные у ApiService.
 *
 * Адреса относительные (/api/...): фронт и API живут на одном домене
 * http://hello-docker.loc, поэтому CORS не нужен.
 *
 * Важная особенность этого PHP-сервера: он читает тело запроса из формы
 * (application/x-www-form-urlencoded), а не из JSON. Поэтому POST/PUT/DELETE
 * мы передаём HttpParams — HttpClient сам отправит его как форму.
 */
@Injectable({ providedIn: 'root' })
export class ApiService {
  private readonly http = inject(HttpClient);

  // ---------- Альбомы ----------

  getAlbums(): Observable<Album[]> {
    return this.http.get<Album[]>('/api/albums/all');
  }

  getAlbum(id: number): Observable<Album> {
    return this.http.get<Album>('/api/albums', { params: this.params({ id }) });
  }

  createAlbum(album: AlbumPayload): Observable<Album> {
    return this.http.post<Album>('/api/albums', this.params(album));
  }

  updateAlbum(id: number, album: AlbumPayload): Observable<Album> {
    // id обязателен в теле PUT-запроса: по нему сервер находит запись.
    return this.http.put<Album>('/api/albums', this.params({ id, ...album }));
  }

  deleteAlbum(id: number): Observable<void> {
    // Сервер читает DELETE-параметры из тела запроса, поэтому передаём
    // параметры в опцию body, а не в URL.
    return this.http.delete<void>('/api/albums', { body: this.params({ id }) });
  }

  // ---------- Песни ----------

  getSongs(): Observable<Song[]> {
    return this.http.get<Song[]>('/api/songs/all');
  }

  getSong(id: number): Observable<Song> {
    return this.http.get<Song>('/api/songs', { params: this.params({ id }) });
  }

  createSong(song: SongPayload): Observable<Song> {
    // При создании песни без альбома поле albumId не отправляем совсем:
    // сервер сам запишет null. Если отправить 0, он будет искать альбом с id 0.
    return this.http.post<Song>(
      '/api/songs',
      this.params({ ...song, albumId: song.albumId ?? undefined }),
    );
  }

  updateSong(id: number, song: SongPayload): Observable<Song> {
    // А вот в PUT albumId=0 — это команда «отвязать альбом» (записать null).
    // Поэтому null из формы превращаем в 0.
    return this.http.put<Song>(
      '/api/songs',
      this.params({ id, ...song, albumId: song.albumId ?? 0 }),
    );
  }

  deleteSong(id: number): Observable<void> {
    return this.http.delete<void>('/api/songs', { body: this.params({ id }) });
  }

  /**
   * Загрузка аудиофайла песни: POST /api/songs/file, поля id и file.
   * FormData отправляется как multipart/form-data. Content-Type браузер
   * выставит сам вместе с boundary, поэтому заголовок вручную не задаём.
   */
  uploadSongFile(songId: number, file: File): Observable<SongFile> {
    const form = new FormData();
    form.append('id', String(songId));
    form.append('file', file);
    return this.http.post<SongFile>('/api/songs/file', form);
  }

  /**
   * Адрес потока для тега <audio>. Токен передаётся в query-параметре get_token:
   * тег <audio> не умеет добавлять заголовок Authorization, а серверный
   * GetTokenMiddleware умеет превращать get_token в Authorization: Bearer.
   */
  songStreamUrl(songId: number, token: string): string {
    const query = new HttpParams().set('id', String(songId)).set('get_token', token);
    return `/api/songs/stream?${query.toString()}`;
  }

  // ---------- Исполнители ----------

  getSingers(): Observable<Singer[]> {
    return this.http.get<Singer[]>('/api/singers/all');
  }

  createSinger(name: string): Observable<Singer> {
    return this.http.post<Singer>('/api/singers', this.params({ name }));
  }

  updateSinger(id: number, name: string): Observable<Singer> {
    return this.http.put<Singer>('/api/singers', this.params({ id, name }));
  }

  deleteSinger(id: number): Observable<void> {
    return this.http.delete<void>('/api/singers', { body: this.params({ id }) });
  }

  // ---------- Авторизация и текущий пользователь ----------

  login(email: string, password: string): Observable<AuthSession> {
    return this.http.post<AuthSession>('/api/auth/login', this.params({ email, password }));
  }

  register(email: string, password: string): Observable<User> {
    return this.http.post<User>('/api/auth/register', this.params({ email, password }));
  }

  logout(): Observable<void> {
    return this.http.post<void>('/api/auth/logout', null);
  }

  getMe(): Observable<User> {
    return this.http.get<User>('/api/users/me');
  }

  /**
   * Собирает HttpParams из обычного объекта.
   * undefined пропускаем (поле не отправляется), null превращаем в строку,
   * массив id склеиваем через запятую — сервер принимает формат singerIds=1,3.
   */
  private params(data: object): HttpParams {
    let params = new HttpParams();

    for (const [key, value] of Object.entries(data)) {
      if (value === undefined) {
        continue;
      }
      if (Array.isArray(value)) {
        params = params.set(key, value.join(','));
      } else {
        params = params.set(key, String(value));
      }
    }

    return params;
  }
}
