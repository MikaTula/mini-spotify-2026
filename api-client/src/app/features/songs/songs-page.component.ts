import {
  afterRenderEffect, ChangeDetectionStrategy,
  Component,
  computed,
  ElementRef,
  inject, input,
  OnInit,
  signal,
  viewChild,
} from '@angular/core';
import { forkJoin } from 'rxjs';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog, MatDialogModule } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTableModule } from '@angular/material/table';
import { MatTooltipModule } from '@angular/material/tooltip';
import { ApiService } from '../../core/api/api.service';
import { Album, Singer, Song } from '../../core/api/models';
import { AuthStore } from '../../core/auth/auth.store';
import { NotifyService } from '../../core/notify.service';
import { SongFormDialogComponent } from './song-form-dialog.component';
import {NgForOf} from '@angular/common';

/** Страница «Песни»: таблица, CRUD, загрузка аудиофайла и плеер. */
@Component({
  selector: 'app-songs-page',
  imports: [
    MatButtonModule,
    MatDialogModule,
    MatIconModule,
    MatProgressBarModule,
    MatTableModule,
    MatTooltipModule,
  ],
  templateUrl: './songs-page.component.html'
})
export class SongsPageComponent implements OnInit {
  private readonly api = inject(ApiService);
  private readonly dialog = inject(MatDialog);
  private readonly notify = inject(NotifyService);
  protected readonly auth = inject(AuthStore);

  protected items = ['test1','test2','test3','test4'];

  readonly songs = signal<Song[]>([]);
  readonly albums = signal<Album[]>([]);
  readonly singers = signal<Singer[]>([]);
  readonly loading = signal(false);

  /** id песни, которая сейчас загружает файл (чтобы показать прогресс/запретить клики). */
  readonly uploadingId = signal<number | null>(null);

  // --- Состояние плеера ---
  readonly playingSong = signal<Song | null>(null);
  /**
   * URL потока — обычная относительная строка /api/songs/stream?id=..&get_token=..
   * DomSanitizer здесь не нужен: Angular пропускает относительные URL в [src],
   * а токен в query-параметре безопасен. (SafeResourceUrl из
   * bypassSecurityTrustResourceUrl для src у <audio> не подходит: Angular 22
   * ждёт SafeUrl и иначе подставляет строку "SafeValue must use [property]=binding".)
   */
  readonly streamUrl = signal<string | null>(null);
  readonly playerError = signal<string | null>(null);

  /** Ссылка на <audio> из шаблона: элемент есть, только пока выбрана песня. */
  private readonly audio = viewChild<ElementRef<HTMLAudioElement>>('audio');

  readonly columns = ['name', 'album', 'singers', 'actions'];

  constructor() {
    // Как только <audio> с новым src оказался в DOM, запускаем воспроизведение.
    // Атрибута autoplay недостаточно: после ручной паузы браузер не запускает
    // следующий трек сам, поэтому зовём play() явно. Ошибку (автозапуск запрещён,
    // файла нет, формат не поддерживается) обрабатывает onAudioError().
    afterRenderEffect(() => {
      const song = this.playingSong();
      const audio = this.audio()?.nativeElement;
      if (song && audio) {
        audio.play().catch(() => {});
      }
    });
  }

  private readonly albumNames = computed(() => {
    const map = new Map<number, string>();
    for (const album of this.albums()) {
      map.set(album.id, album.name);
    }
    return map;
  });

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

  load(): void {
    this.loading.set(true);

    // Песни, альбомы и исполнителей получаем параллельно одним forkJoin.
    forkJoin({
      songs: this.api.getSongs(),
      albums: this.api.getAlbums(),
      singers: this.api.getSingers(),
    }).subscribe({
      next: ({ songs, albums, singers }) => {
        this.songs.set(songs);
        this.albums.set(albums);
        this.singers.set(singers);
        this.loading.set(false);
      },
      // Текст ошибки загрузки показывает errorInterceptor розовой плашкой.
      error: () => this.loading.set(false),
    });
  }

  albumName(albumId: number | null): string {
    if (albumId === null) {
      return '—';
    }
    return this.albumNames().get(albumId) ?? `#${albumId}`;
  }

  singerNamesFor(ids: number[]): string {
    const map = this.singerNames();
    return ids.map((id) => map.get(id) ?? `#${id}`).join(', ');
  }

  openForm(song: Song | null): void {
    const ref = this.dialog.open(SongFormDialogComponent, {
      data: { song, albums: this.albums(), singers: this.singers() },
      autoFocus: 'first-tabbable',
    });

    ref.afterClosed().subscribe((saved: boolean | undefined) => {
      if (saved) {
        this.notify.success(song ? 'Песня обновлена' : 'Песня создана');
        this.load();
      }
    });
  }

  remove(song: Song): void {
    if (!confirm(`Удалить песню «${song.name}» вместе с загруженным файлом?`)) {
      return;
    }

    this.api.deleteSong(song.id).subscribe({
      next: () => {
        // Если удалили песню, которая играла, останавливаем плеер.
        if (this.playingSong()?.id === song.id) {
          this.stop();
        }
        this.notify.success('Песня удалена');
        this.load();
      },
      // Текст ошибки уже показал errorInterceptor.
      error: () => {},
    });
  }

  /**
   * Загрузка файла. Вызывается из (change) скрытого <input type="file">.
   * После ответа очищаем input, чтобы можно было выбрать тот же файл ещё раз.
   */
  upload(song: Song, input: HTMLInputElement): void {
    const file = input.files?.[0];
    if (!file) {
      return;
    }

    this.uploadingId.set(song.id);
    this.api.uploadSongFile(song.id, file).subscribe({
      next: (info) => {
        this.uploadingId.set(null);
        input.value = '';
        this.notify.success(`Файл «${info.name}» загружен (${info.size} байт)`);
      },
      error: () => {
        // Ошибку (403, 404, 500...) уже показал errorInterceptor; здесь только
        // возвращаем форму в исходное состояние.
        this.uploadingId.set(null);
        input.value = '';
      },
    });
  }

  /** Включает песню в плеере: собирает URL потока с токеном в get_token. */
  play(song: Song): void {
    const token = this.auth.token();
    if (!token) {
      return;
    }

    this.playerError.set(null);

    // Эта же песня уже в плеере (например, на паузе): URL не меняется,
    // поэтому просто продолжаем воспроизведение.
    if (this.playingSong()?.id === song.id) {
      this.audio()
        ?.nativeElement.play()
        .catch(() => {});
      return;
    }

    this.playingSong.set(song);
    this.streamUrl.set(this.api.songStreamUrl(song.id, token));
  }

  stop(): void {
    this.audio()?.nativeElement.pause();
    this.playingSong.set(null);
    this.streamUrl.set(null);
    this.playerError.set(null);
  }

  /** Событие error у <audio>: файла нет (404) или браузер не смог его декодировать. */
  onAudioError(): void {
    this.playerError.set('Не удалось воспроизвести: файл не загружен или формат не поддерживается');
  }
}
