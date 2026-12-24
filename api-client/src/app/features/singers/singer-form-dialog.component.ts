import {Component, inject, OnInit, signal} from '@angular/core';
import {FormBuilder, FormControl, ReactiveFormsModule} from '@angular/forms';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { ApiService } from '../../core/api/api.service';
import { toApiError } from '../../core/api/api-error';
import { Singer } from '../../core/api/models';
import { controlError, createServerErrorMatcher, validators } from '../../core/validation';

export interface SingerDialogData {
  singer: Singer | null;
}

/** Диалог создания/изменения исполнителя: POST /api/singers или PUT /api/singers. */
@Component({
  selector: 'app-singer-form-dialog',
  imports: [
    ReactiveFormsModule,
    MatButtonModule,
    MatDialogModule,
    MatFormFieldModule,
    MatInputModule,
    MatProgressBarModule,
  ],
  templateUrl: './singer-form-dialog.component.html',
})
export class SingerFormDialogComponent implements OnInit {
  private readonly api = inject(ApiService);
  private readonly fb = inject(FormBuilder);
  protected readonly dialogRef = inject(MatDialogRef<SingerFormDialogComponent>);
  protected readonly data = inject<SingerDialogData>(MAT_DIALOG_DATA);

  readonly nameVal = signal<string>('');

  readonly saving = signal(false);
  readonly fieldErrors = signal<Record<string, string>>({});

  // Правила — как в SingerRequest.php: name (required, max:80).
  // max(80) считает байты, как strlen в PHP; validators.name проверяет имя после trim.
  // В PUT сервер name не проверяет, поэтому пустое имя отсекает именно форма.
  readonly form = this.fb.nonNullable.group({
    // name: [this.data.singer?.name ?? '', [validators.name(80)]],
    name: [this.data.singer?.name ?? '', [validators.name(100)]],
  });

  protected readonly errorOf = controlError;
  protected readonly matcherFor = createServerErrorMatcher(this.fieldErrors);


  ngOnInit() {
    this.form.controls.name.valueChanges.subscribe((val) => {
      this.nameVal.set('Имя ' + val);
    })
  }
  save(): void {
    this.fieldErrors.set({});

    if (this.form.invalid || this.saving()) {
      this.form.markAllAsTouched();
      return;
    }

    const name = this.form.getRawValue().name.trim();

    this.saving.set(true);
    const request = this.data.singer
      ? this.api.updateSinger(this.data.singer.id, name)
      : this.api.createSinger(name);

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
