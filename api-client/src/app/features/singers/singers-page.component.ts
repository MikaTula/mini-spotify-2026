import { Component, inject, OnInit, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog, MatDialogModule } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTableModule } from '@angular/material/table';
import { MatTooltipModule } from '@angular/material/tooltip';
import { ApiService } from '../../core/api/api.service';
import { Singer } from '../../core/api/models';
import { NotifyService } from '../../core/notify.service';
import { SingerFormDialogComponent } from './singer-form-dialog.component';

/** Страница «Исполнители»: общий каталог, доступен только авторизованным. */
@Component({
  selector: 'app-singers-page',
  imports: [
    MatButtonModule,
    MatDialogModule,
    MatIconModule,
    MatProgressBarModule,
    MatTableModule,
    MatTooltipModule,
  ],
  templateUrl: './singers-page.component.html',
})
export class SingersPageComponent implements OnInit {
  private readonly api = inject(ApiService);
  private readonly dialog = inject(MatDialog);
  private readonly notify = inject(NotifyService);

  readonly singers = signal<Singer[]>([]);
  readonly loading = signal(false);

  readonly columns = ['id', 'name', 'actions'];

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.loading.set(true);

    this.api.getSingers().subscribe({
      next: (singers) => {
        this.singers.set(singers);
        this.loading.set(false);
      },
      // Текст ошибки загрузки показывает errorInterceptor розовой плашкой.
      error: () => this.loading.set(false),
    });
  }

  openForm(singer: Singer | null): void {
    const ref = this.dialog.open(SingerFormDialogComponent, { data: { singer } });

    ref.afterClosed().subscribe((saved: boolean | undefined) => {
      if (saved) {
        this.notify.success(singer ? 'Исполнитель обновлён' : 'Исполнитель создан');
        this.load();
      }
    });
  }

  remove(singer: Singer): void {
    if (!confirm(`Удалить исполнителя «${singer.name}»?`)) {
      return;
    }

    this.api.deleteSinger(singer.id).subscribe({
      next: () => {
        this.notify.success('Исполнитель удалён');
        this.load();
      },
      // Если исполнитель ещё указан в альбоме или песне, сервер вернёт 409
      // "Singer is in use" — плашку с этим текстом покажет errorInterceptor.
      error: () => {},
    });
  }
}
