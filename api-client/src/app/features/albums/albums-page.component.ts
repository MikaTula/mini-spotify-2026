import { Component, computed, inject, OnInit, signal } from '@angular/core';
import { forkJoin } from 'rxjs';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog, MatDialogModule } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTableModule } from '@angular/material/table';
import { MatTooltipModule } from '@angular/material/tooltip';
import { ApiService } from '../../core/api/api.service';
import { Album, Singer } from '../../core/api/models';
import { AuthStore } from '../../core/auth/auth.store';
import { NotifyService } from '../../core/notify.service';
import { AlbumFormDialogComponent } from './album-form-dialog.component';

/** Страница «Альбомы»: таблица + кнопки создания, изменения и удаления. */
@Component({
  selector: 'app-albums-page',
  imports: [
    MatButtonModule,
    MatDialogModule,
    MatIconModule,
    MatProgressBarModule,
    MatTableModule,
    MatTooltipModule,
  ],
  templateUrl: './albums-page.component.html',
})
export class AlbumsPageComponent implements OnInit {
  private readonly api = inject(ApiService);
  private readonly dialog = inject(MatDialog);
  private readonly notify = inject(NotifyService);
  // protected — чтобы шаблон мог обращаться к auth.canEdit(...).
  protected readonly auth = inject(AuthStore);

  readonly albums = signal<Album[]>([]);
  readonly singers = signal<Singer[]>([]);
  readonly loading = signal(false);

  readonly columns = ['name', 'year', 'singers', 'actions'];

  /** Карта id исполнителя -> его имя, чтобы не искать по массиву в шаблоне. */
  private readonly singerNames = computed(() => {
    const map = new Map<number, string>();
    for (const singer of this.singers()) {
      map.set(singer.id, singer.name);
    }
    return map;
  });

  ngOnInit(): void {
    this.load();
  }

  /** Загружает альбомы и справочник исполнителей параллельно. */
  load(): void {
    this.loading.set(true);

    forkJoin({
      albums: this.api.getAlbums(),
      singers: this.api.getSingers(),
    }).subscribe({
      next: ({ albums, singers }) => {
        this.albums.set(albums);
        this.singers.set(singers);
        this.loading.set(false);
      },
      // Текст ошибки загрузки показывает errorInterceptor розовой плашкой.
      error: () => this.loading.set(false),
    });
  }

  singerNamesFor(ids: number[]): string {
    const map = this.singerNames();
    return ids.map((id) => map.get(id) ?? `#${id}`).join(', ');
  }

  /** Открывает диалог с формой. data: null — создание, иначе — редактирование. */
  openForm(album: Album | null): void {
    const ref = this.dialog.open(AlbumFormDialogComponent, {
      // Исполнителей страница уже загрузила для таблицы — передаём их в диалог,
      // чтобы не делать второй такой же запрос (как в диалоге песни).
      data: { album, singers: this.singers() },
      autoFocus: 'first-tabbable',
    });

    // Диалог вернёт true, если запись сохранилась.
    ref.afterClosed().subscribe((saved: boolean | undefined) => {
      if (saved) {
        this.notify.success(album ? 'Альбом обновлён' : 'Альбом создан');
        this.load();
      }
    });
  }

  remove(album: Album): void {
    if (!confirm(`Удалить альбом «${album.name}»? Песни останутся, но без альбома.`)) {
      return;
    }

    this.api.deleteAlbum(album.id).subscribe({
      next: () => {
        this.notify.success('Альбом удалён');
        this.load();
      },
      // Текст ошибки (403, 404, 500...) уже показал errorInterceptor розовой плашкой.
      error: () => {},
    });
  }
}
