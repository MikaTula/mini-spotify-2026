import { inject } from '@angular/core';
import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';
import { AuthStore } from './auth.store';

/**
 * Функциональный интерцептор — перехватывает ВСЕ запросы HttpClient.
 *
 * 1. Если пользователь вошёл, добавляет заголовок Authorization: Bearer <token>.
 *    Сервер ждёт именно его (кроме потока аудио, где токен идёт в get_token).
 * 2. Если сервер ответил 401 (токен просрочен, отозван или удалён),
 *    сбрасывает сессию и отправляет на страницу входа.
 *
 * Саму плашку с текстом ошибки показывает errorInterceptor (core/api/error.interceptor.ts).
 */
export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const auth = inject(AuthStore);
  const router = inject(Router);

  const token = auth.token();

  // Токен добавляем только к запросам нашего API.
  const authReq =
    token && req.url.startsWith('/api/')
      ? req.clone({ setHeaders: { Authorization: `Bearer ${token}` } })
      : req;

  return next(authReq).pipe(
    catchError((error: unknown) => {
      // 401 на самом login — это просто неверный пароль, его покажет форма.
      // Поэтому сессию сбрасываем только если она была и это не запрос входа.
      if (
        error instanceof HttpErrorResponse &&
        error.status === 401 &&
        auth.isAuthenticated() &&
        !req.url.startsWith('/api/auth/login')
      ) {
        auth.clear();
        router.navigate(['/login']);
      }

      // Ошибку пробрасываем дальше, чтобы компонент мог показать её текст.
      return throwError(() => error);
    }),
  );
};
