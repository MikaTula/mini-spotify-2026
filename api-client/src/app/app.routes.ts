import { Routes } from '@angular/router';
import { authGuard, guestGuard } from './core/auth/auth.guard';
import {AlbumsPageComponent} from './features/albums/albums-page.component';

/**
 * Маршруты приложения. Пути указаны БЕЗ префикса /app:
 * baseHref "/app/" уже учтён роутером, поэтому /app/albums — это маршрут 'albums'.
 *
 * loadComponent — ленивая загрузка: код страницы скачивается только при переходе на неё,
 * поэтому начальная сборка остаётся меньше.
 */
export const routes: Routes = [
  // Корень /app/ перенаправляем на список альбомов.
  { path: '', pathMatch: 'full', redirectTo: 'albums' },

  // Формы входа и регистрации — только для гостей (guestGuard).
  {
    path: 'login',
    canActivate: [guestGuard],
    loadComponent: () => import('./features/auth/login.component').then((m) => m.LoginComponent),
  },
  {
    path: 'register',
    canActivate: [guestGuard],
    loadComponent: () =>
      import('./features/auth/register.component').then((m) => m.RegisterComponent),
  },

  // Разделы каталога — только для вошедших (authGuard).
  {
    path: 'albums',
    canActivate: [authGuard],
    component: AlbumsPageComponent
    // loadComponent: () =>
    //   import('./features/albums/albums-page.component').then((m) => m.AlbumsPageComponent),
  },
  {
    path: 'songs',
    canActivate: [authGuard],
    loadComponent: () =>
      import('./features/songs/songs-page.component').then((m) => m.SongsPageComponent),
  },
  {
    path: 'singers',
    canActivate: [authGuard],
    loadComponent: () =>
      import('./features/singers/singers-page.component').then((m) => m.SingersPageComponent),
  },

  // Любой неизвестный адрес — страница 404.
  {
    path: '**',
    loadComponent: () =>
      import('./features/not-found/not-found.component').then((m) => m.NotFoundComponent),
  },
];
