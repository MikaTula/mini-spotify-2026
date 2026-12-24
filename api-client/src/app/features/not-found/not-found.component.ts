import { Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';

/** Страница для несуществующих адресов (/app/что-угодно). */
@Component({
  selector: 'app-not-found',
  imports: [RouterLink, MatButtonModule],
  template: `
    <section class="page">
      <h1>404 — страница не найдена</h1>
      <a mat-flat-button routerLink="/albums">К альбомам</a>
    </section>
  `,
})
export class NotFoundComponent {}
