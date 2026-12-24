import { HttpErrorResponse } from '@angular/common/http';
import { ApiError } from './models';

/**
 * Приводит любую ошибку HttpClient к одному виду ApiError.
 * Нужно, чтобы компоненты не разбирали HttpErrorResponse каждый раз заново.
 */
export function toApiError(error: unknown): ApiError {
  if (!(error instanceof HttpErrorResponse)) {
    return { status: 0, message: 'Непредвиденная ошибка', fieldErrors: null };
  }

  // status 0 бывает, когда сервер недоступен или запрос заблокирован браузером.
  if (error.status === 0) {
    return { status: 0, message: 'Нет связи с сервером', fieldErrors: null };
  }

  const body = error.error;

  // Тело ошибки может быть объектом: либо { message: "..." }, либо ошибками полей.
  if (body && typeof body === 'object' && !Array.isArray(body)) {
    if (typeof body.message === 'string') {
      return { status: error.status, message: body.message, fieldErrors: null };
    }

    // Ответ 400 от валидатора: { "name": "Required", "year": "Must be int" }.
    const fieldErrors: Record<string, string> = {};
    for (const [field, value] of Object.entries(body)) {
      if (typeof value === 'string') {
        fieldErrors[field] = value;
      }
    }
    return { status: error.status, message: 'Проверьте заполнение полей', fieldErrors };
  }

  return { status: error.status, message: error.message, fieldErrors: null };
}
