import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTooltipModule } from '@angular/material/tooltip';
import { AuthStore } from '../../core/auth/auth.store';
import { NotifyService } from '../../core/notify.service';
import { controlError, validators } from '../../core/validation';

/** Страница входа: email + пароль -> POST /api/auth/login. */
@Component({
  selector: 'app-login',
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
  templateUrl: './login.component.html',
})
export class LoginComponent {
  private readonly fb = inject(FormBuilder);
  private readonly auth = inject(AuthStore);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);
  private readonly notify = inject(NotifyService);

  readonly loading = signal(false);
  /** Показывать пароль открытым текстом (глаз в поле пароля). */
  readonly showPassword = signal(false);

  // Правила — как в LoginRequest.php: email (required, email, max:255),
  // password (required, min:4, max:72). Тексты ошибок те же, что у сервера.
  readonly form = this.fb.nonNullable.group({
    email: ['', [validators.required, validators.email, validators.max(255)]],
    password: ['', [validators.required, validators.min(4), validators.max(72)]],
  });

  /** Текст ошибки поля для шаблона (см. core/validation.ts). */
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

    this.auth.login(email, password).subscribe({
      next: (user) => {
        this.loading.set(false);
        this.notify.success(`Здравствуйте, ${user.email}`);
        // authGuard кладёт в query-параметр returnUrl адрес, куда пользователь шёл
        // до входа. Берём его, только если это внутренний путь нашего приложения
        // (начинается с одного '/'), иначе — на список альбомов.
        const returnUrl = this.route.snapshot.queryParamMap.get('returnUrl');
        if (returnUrl && returnUrl.startsWith('/') && !returnUrl.startsWith('//')) {
          this.router.navigateByUrl(returnUrl);
        } else {
          this.router.navigate(['/albums']);
        }
      },
      error: () => {
        // Неверный пароль и неверный email сервер отдаёт одинаково:
        // 401 Invalid email or password — текст покажет errorInterceptor.
        this.loading.set(false);
      },
    });
  }
}
