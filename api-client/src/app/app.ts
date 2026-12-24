import { Component, inject } from '@angular/core';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatToolbarModule } from '@angular/material/toolbar';
import { MatTooltipModule } from '@angular/material/tooltip';
import { AuthStore } from './core/auth/auth.store';

/**
 * Корневой компонент: верхняя панель с навигацией и <router-outlet>,
 * в который Router подставляет компонент текущего маршрута.
 */
@Component({
  selector: 'app-root',
  imports: [
    RouterOutlet,
    RouterLink,
    RouterLinkActive,
    MatToolbarModule,
    MatButtonModule,
    MatIconModule,
    MatTooltipModule,
  ],
  templateUrl: './app.html',
  styleUrl: './app.scss',
})
export class App {
  // protected — шаблон обращается к auth.isAuthenticated(), auth.user() и т.д.
  protected readonly auth = inject(AuthStore);

  constructor() {
    // Если в localStorage осталась сессия, проверяем токен на сервере (GET /api/users/me):
    // истёкший токен даст 401, и authInterceptor отправит на страницу входа.
    this.auth.refreshUser();
  }
}
