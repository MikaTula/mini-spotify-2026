import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTooltipModule } from '@angular/material/tooltip';
import { AuthStore } from '../../core/auth/auth.store';
import { controlError, validators } from '../../core/validation';

/**
 * Регистрация: POST /api/auth/register.
 * Сервер создаёт НЕактивного пользователя и шлёт письмо со ссылкой активации
 * на Mailpit (http://127.0.0.1:8025). Сессия при регистрации не создаётся,
 * поэтому после успеха показываем подсказку «проверьте почту».
 */
@Component({
  selector: 'app-register',
  imports: [
    ReactiveFormsModule,
    RouterLink,
    MatButtonModule,
    MatCardModule,
    MatFormFieldModule,
    MatIconModule,
    MatInputModule,
    MatProgressBarModule,
    MatTooltipModule,
  ],
  templateUrl: './register.component.html',
})
export class RegisterComponent {
  private readonly fb = inject(FormBuilder);
  private readonly auth = inject(AuthStore);

  readonly loading = signal(false);
  readonly registeredEmail = signal<string | null>(null);
  /** Веб-интерфейс Mailpit на учебном стенде (см. README). */
  protected readonly mailpitUrl = 'http://127.0.0.1:8025';
  /** Показывать пароль открытым текстом (глаз в поле пароля). */
  readonly showPassword = signal(false);

  // Правила — как в RegisterRequest.php: email (required, email, max:255),
  // password (required, min:4, max:72). Тексты ошибок те же, что у сервера.
  readonly form = this.fb.nonNullable.group({
    email: ['', [validators.required, validators.email, validators.max(255)]],
    password: ['', [validators.required, validators.min(4), validators.max(72)]],
  });

  protected readonly errorOf = controlError;

  togglePassword(): void {
    this.showPassword.update((visible) => !visible);
  }

  submit(): void {
    if (this.form.invalid || this.loading()) {
      this.form.markAllAsTouched();
      return;
    }

    this.loading.set(true);
    const { email, password } = this.form.getRawValue();

    this.auth.register(email, password).subscribe({
      next: (user) => {
        this.loading.set(false);
        this.registeredEmail.set(user.email);
      },
      error: () => {
        // 409 «email занят» или 400 — текст сервера покажет errorInterceptor.
        this.loading.set(false);
      },
    });
  }
}
