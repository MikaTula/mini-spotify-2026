import { Component, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule } from '@angular/forms';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatSelectModule } from '@angular/material/select';
import { ApiService } from '../../core/api/api.service';
import { toApiError } from '../../core/api/api-error';
import { Album, Singer } from '../../core/api/models';
import { controlError, createServerErrorMatcher, validators } from '../../core/validation';

/** Что передаём в диалог: album === null — создаём новый, singers — справочник со страницы. */
export interface AlbumDialogData {
  album: Album | null;
  singers: Singer[];
}

/**
 * Диалог создания/изменения альбома.
 * Форма шлёт POST /api/albums или PUT /api/albums, ошибки сервера показывает под полями.
 */
@Component({
  selector: 'app-album-form-dialog',
  imports: [
    ReactiveFormsModule,
    MatButtonModule,
    MatDialogModule,
    MatFormFieldModule,
    MatInputModule,
    MatProgressBarModule,
    MatSelectModule,
  ],
  templateUrl: './album-form-dialog.component.html',
})
export class AlbumFormDialogComponent {
  private readonly api = inject(ApiService);
  private readonly fb = inject(FormBuilder);
  protected readonly dialogRef = inject(MatDialogRef<AlbumFormDialogComponent>);
  protected readonly data = inject<AlbumDialogData>(MAT_DIALOG_DATA);

  readonly saving = signal(false);
  /** Ошибки валидации от сервера: { name: "...", year: "..." }. */
  readonly fieldErrors = signal<Record<string, string>>({});

  // Правила — как в AlbumRequest.php: name (required, max:20), year (required, int),
  // singerIds (ids; пустой список допустим — альбом может быть без исполнителей).
  // max(20) считает байты, как strlen в PHP: 20 латинских или 10 кириллических букв.
  readonly form = this.fb.nonNullable.group({
    name: [this.data.album?.name ?? '', [validators.name(20)]],
    year: [
      this.data.album?.year ?? new Date().getFullYear(),
      [validators.required, validators.int],
    ],
    singerIds: [this.data.album?.singerIds ?? [], [validators.ids]],
  });

  /** Текст ошибки поля для шаблона (совпадает с текстом сервера). */
  protected readonly errorOf = controlError;
  /** Показывает ошибку поля и при ответе сервера 400 с fieldErrors. */
  protected readonly matcherFor = createServerErrorMatcher(this.fieldErrors);

  save(): void {
    this.fieldErrors.set({});

    if (this.form.invalid || this.saving()) {
      this.form.markAllAsTouched();
      return;
    }

    const value = this.form.getRawValue();
    const payload = {
      name: value.name.trim(),
      year: Number(value.year),
      singerIds: value.singerIds,
    };

    this.saving.set(true);
    const request = this.data.album
      ? this.api.updateAlbum(this.data.album.id, payload)
      : this.api.createAlbum(payload);

    request.subscribe({
      next: () => {
        this.saving.set(false);
        this.dialogRef.close(true); // true = «сохранено», родитель перечитает список
      },
      error: (err: unknown) => {
        // Общий текст ошибки (404, 409, 500...) показывает errorInterceptor плашкой,
        // а ошибки конкретных полей (400) выводим под полями формы.
        this.saving.set(false);
        this.fieldErrors.set(toApiError(err).fieldErrors ?? {});
      },
    });
  }
}
