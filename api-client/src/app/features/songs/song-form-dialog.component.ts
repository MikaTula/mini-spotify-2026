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
import { Album, Singer, Song } from '../../core/api/models';
import { controlError, createServerErrorMatcher, validators } from '../../core/validation';

/** В диалог передаём саму песню и уже загруженные справочники. */
export interface SongDialogData {
  song: Song | null;
  albums: Album[];
  singers: Singer[];
}

/** Диалог создания/изменения песни: POST /api/songs или PUT /api/songs. */
@Component({
  selector: 'app-song-form-dialog',
  imports: [
    ReactiveFormsModule,
    MatButtonModule,
    MatDialogModule,
    MatFormFieldModule,
    MatInputModule,
    MatProgressBarModule,
    MatSelectModule,
  ],
  templateUrl: './song-form-dialog.component.html',
})
export class SongFormDialogComponent {
  private readonly api = inject(ApiService);
  private readonly fb = inject(FormBuilder);
  protected readonly dialogRef = inject(MatDialogRef<SongFormDialogComponent>);
  protected readonly data = inject<SongDialogData>(MAT_DIALOG_DATA);

  readonly saving = signal(false);
  readonly fieldErrors = signal<Record<string, string>>({});

  // Правила — как в SongRequest.php для POST: name (required, max:80), albumId (int, если выбран),
  // singerIds (ids; пустой список допустим). max(80) считает байты, как strlen в PHP.
  // validators.name проверяет имя после trim (его и отправляем), а не сырой ввод.
  // В PUT сервер name не проверяет вовсе, поэтому клиент здесь прикрывает и редактирование.
  // albumId: null означает «без альбома» — в select это отдельный пункт, validators.int
  // пустое значение пропускает.
  readonly form = this.fb.nonNullable.group({
    name: [this.data.song?.name ?? '', [validators.name(80)]],
    albumId: this.fb.control<number | null>(this.data.song?.albumId ?? null, [validators.int]),
    singerIds: [this.data.song?.singerIds ?? [], [validators.ids]],
  });

  protected readonly errorOf = controlError;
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
      albumId: value.albumId,
      singerIds: value.singerIds ?? [],
    };

    this.saving.set(true);
    // ApiService сам решит, как передать albumId=null:
    // при создании не отправит поле, при обновлении пошлёт albumId=0.
    const request = this.data.song
      ? this.api.updateSong(this.data.song.id, payload)
      : this.api.createSong(payload);

    request.subscribe({
      next: () => {
        this.saving.set(false);
        this.dialogRef.close(true);
      },
      error: (err: unknown) => {
        // Общий текст ошибки показывает errorInterceptor, ошибки полей — под полями.
        this.saving.set(false);
        this.fieldErrors.set(toApiError(err).fieldErrors ?? {});
      },
    });
  }
}
