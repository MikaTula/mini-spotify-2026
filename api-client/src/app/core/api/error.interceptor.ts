import { inject } from '@angular/core';
import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { catchError, throwError } from 'rxjs';
import { NotifyService } from '../notify.service';
import { toApiError } from './api-error';
import { ApiError } from './models';

/**
 * Показывает ошибки запросов.
 *
 * Любой ответ 4xx/5xx (и обрыв связи, status 0) показывается розовой плашкой
 * внизу экрана — тем же snackbar, но с классом error-snackbar.
 * Исключения:
 *  - 400 с ошибками полей (fieldErrors) плашкой не дублируем: диалог сам
 *    выводит текст под каждым полем;
 *  - ошибка выхода из аккаунта (logout) не показывается: сессию всё равно
 *    чистим локально.
 *
 * Ошибка при этом не «съедается»: throwError пробрасывает её дальше, чтобы
 * компонент, например диалог, мог взять fieldErrors или снять флаг загрузки.
 */
export const errorInterceptor: HttpInterceptorFn = (req, next) => {
  const notify = inject(NotifyService);

  return next(req).pipe(
    catchError((error: unknown) => {
      if (error instanceof HttpErrorResponse && !req.url.startsWith('/api/auth/logout')) {
        const apiError = toApiError(error);
        const hasFieldErrors =
          !!apiError.fieldErrors && Object.keys(apiError.fieldErrors).length > 0;

        if (!hasFieldErrors) {
          notify.error(describeError(req.url, error, apiError));
        }
      }

      // Пробрасываем ошибку дальше: её обработает компонент (authInterceptor
      // подписан раньше и тоже получит ошибку).
      return throwError(() => error);
    }),
  );
};

/**
 * Переводит HttpErrorResponse в понятный пользователю текст.
 * Ошибка валидации приходит от API с полем message, ошибка авторизации — без него.
 */
function describeError(url: string, error: HttpErrorResponse, apiError: ApiError): string {
  // Запрос не дошёл до сервера: нет сети, сервер недоступен или CORS.
  if (error.status === 0) {
    return 'Нет связи с сервером';
  }

  // 401 при обычном запросе (не вход/регистрация) значит, что токен истёк
  // или отозван: authInterceptor сейчас очистит сессию и уведёт на /login.
  const isAuthEntry = url.startsWith('/api/auth/login') || url.startsWith('/api/auth/register');
  if (error.status === 401 && !isAuthEntry) {
    return 'Сессия истекла. Войдите снова.';
  }

  // 5xx: тело ответа обычно HTML от PHP, а не JSON — не показываем его пользователю.
  if (error.status >= 500) {
    return `Ошибка сервера (${error.status})`;
  }

  // 400/403/404/409: текст от API, например "No such album" или "Singer is in use".
  return apiError.message;
}
