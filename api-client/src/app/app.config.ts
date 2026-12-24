import { ApplicationConfig, provideBrowserGlobalErrorListeners } from '@angular/core';
import { provideRouter } from '@angular/router';
import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { routes } from './app.routes';
import { errorInterceptor } from './core/api/error.interceptor';
import { authInterceptor } from './core/auth/auth.interceptor';

/**
 * Конфигурация приложения (заменяет AppModule из старых версий Angular).
 * Здесь подключаются глобальные провайдеры.
 */
export const appConfig: ApplicationConfig = {
  providers: [
    // Ловит необработанные ошибки в браузере и печатает их в консоль.
    provideBrowserGlobalErrorListeners(),

    // Маршрутизация: какой URL -> какой компонент.
    provideRouter(routes),

    // HttpClient + два интерцептора:
    // authInterceptor добавляет Authorization: Bearer,
    // errorInterceptor показывает ошибки сервера (400/404/500...) розовой плашкой.
    provideHttpClient(withInterceptors([authInterceptor, errorInterceptor])),
  ],
};
