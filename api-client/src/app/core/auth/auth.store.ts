import { computed, inject, Injectable, signal } from '@angular/core';
import { Router } from '@angular/router';
import { map, Observable, tap } from 'rxjs';
import { ApiService } from '../api/api.service';
import { AuthSession, User } from '../api/models';

/** То, что храним в localStorage: токен и данные пользователя. */
interface StoredSession {
  token: string;
  user: User;
}

/** Ключ в localStorage. Свой префикс, чтобы не пересекаться с другими приложениями. */
const STORAGE_KEY = 'mini-spotify.session';

/**
 * Состояние авторизации на signals.
 * Хранит token + user, синхронизирует их с localStorage (сессия живёт после F5),
 * умеет войти, зарегистрироваться и выйти.
 *
 * Учебный компромисс: JWT лежит в localStorage и доступен JS страницы.
 * В реальном приложении токен чаще держат в httpOnly-cookie, чтобы его не украл XSS.
 */
@Injectable({ providedIn: 'root' })
export class AuthStore {
  private readonly api = inject(ApiService);
  private readonly router = inject(Router);

  /** Источник состояния. Снаружи доступен только для чтения через computed ниже. */
  private readonly session = signal<StoredSession | null>(this.readFromStorage());

  readonly token = computed(() => this.session()?.token ?? null);
  readonly user = computed(() => this.session()?.user ?? null);
  readonly isAuthenticated = computed(() => this.session() !== null);
  readonly isAdmin = computed(() => this.user()?.role === 'admin');

  /** Войти: запрос к API, при успехе сохраняем сессию. Возвращает пользователя. */
  login(email: string, password: string): Observable<User> {
    return this.api.login(email, password).pipe(
      // Сохраняем токен и пользователя в сигнал и localStorage.
      tap((session) => this.save(session)),
      // Наружу отдаём только user, токен компонентам не нужен.
      map((session) => session.user),
    );
  }

  /** Зарегистрироваться. Сервер создаёт неактивного пользователя и шлёт письмо. */
  register(email: string, password: string): Observable<User> {
    return this.api.register(email, password);
  }

  /**
   * Проверяет сохранённый токен через GET /api/users/me и обновляет данные
   * пользователя. Вызывается один раз при старте приложения (App).
   * Если токен истёк, придёт 401: authInterceptor очистит сессию и уведёт на /login.
   */
  refreshUser(): void {
    if (!this.isAuthenticated()) {
      return;
    }
    this.api.getMe().subscribe({
      next: (user) => {
        // Пока шёл запрос, пользователь мог нажать «Выйти» — тогда сессии уже нет.
        const current = this.session();
        if (current) {
          this.save({ token: current.token, user });
        }
      },
      // Текст ошибки покажет errorInterceptor, редирект сделает authInterceptor.
      error: () => {},
    });
  }

  /**
   * Выйти: просим сервер погасить текущий токен, затем в любом случае
   * чистим сессию в браузере и уходим на страницу входа.
   * Если запрос не удался (например, токен уже истёк) — локально всё равно выходим.
   */
  logout(): void {
    if (this.token()) {
      this.api.logout().subscribe({ error: () => {} });
    }
    this.clear();
    this.router.navigate(['/login']);
  }

  /** Забыть сессию (используется при выходе и при ответе 401 от сервера). */
  clear(): void {
    localStorage.removeItem(STORAGE_KEY);
    this.session.set(null);
  }

  /**
   * Можно ли редактировать/удалять запись с данным владельцем.
   * По правилам API это владелец или пользователь с ролью admin.
   */
  canEdit(ownerId: number): boolean {
    return this.isAdmin() || this.user()?.id === ownerId;
  }

  private save(session: AuthSession): void {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(session));
    this.session.set(session);
  }

  /** Читает сессию из localStorage при старте приложения. Битые данные игнорируем. */
  private readFromStorage(): StoredSession | null {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) {
        return null;
      }
      const parsed = JSON.parse(raw) as StoredSession;
      if (typeof parsed?.token === 'string' && parsed.user && typeof parsed.user.id === 'number') {
        return parsed;
      }
    } catch {
      // Невалидный JSON — считаем, что сессии нет.
    }
    return null;
  }
}
