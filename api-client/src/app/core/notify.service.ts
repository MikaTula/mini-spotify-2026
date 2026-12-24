import { inject, Injectable } from '@angular/core';
import { MatSnackBar } from '@angular/material/snack-bar';

/**
 * Короткие всплывающие сообщения внизу экрана (MatSnackBar).
 * Обёртка, чтобы в компонентах не повторять настройки длительности и кнопки.
 */
@Injectable({ providedIn: 'root' })
export class NotifyService {
  private readonly snackBar = inject(MatSnackBar);

  /** Подтверждение действия — обычная плашка Material. */
  success(message: string): void {
    this.snackBar.open(message, 'OK', { duration: 3000 });
  }

  /**
   * Ошибка — такая же плашка, но с классом error-snackbar.
   * Его стили в styles.scss красят фон и текст через переменные темы Material
   * (--mat-sys-error / --mat-sys-on-error), поэтому цвет меняется вместе с темой.
   */
  error(message: string): void {
    this.snackBar.open(message, 'Закрыть', {
      duration: 6000,
      panelClass: 'error-snackbar',
    });
  }
}
