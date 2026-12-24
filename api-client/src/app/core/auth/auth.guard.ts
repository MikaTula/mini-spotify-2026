import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { AuthStore } from './auth.store';

/**
 * Guard для маршрутов, куда пускаем только вошедших.
 * Если сессии нет — возвращаем UrlTree на /login, а в query-параметре
 * returnUrl сохраняем адрес, куда пользователь шёл (его использует LoginComponent).
 */
export const authGuard: CanActivateFn = (_route, state) => {
  const auth = inject(AuthStore);
  const router = inject(Router);

  return auth.isAuthenticated()
    ? true
    : router.createUrlTree(['/login'], { queryParams: { returnUrl: state.url } });
};

/**
 * Обратный guard для /login и /register: если пользователь уже вошёл,
 * показывать ему форму входа незачем — отправляем на список альбомов.
 */
export const guestGuard: CanActivateFn = () => {
  const auth = inject(AuthStore);
  const router = inject(Router);

  return auth.isAuthenticated() ? router.createUrlTree(['/albums']) : true;
};
