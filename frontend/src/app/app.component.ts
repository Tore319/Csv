import { Component, inject, signal, viewChild } from '@angular/core';
import type { CsvSession } from './models/csv.models';
import { CsvApiService } from './services/csv-api.service';
import { AdminComponent } from './views/admin/admin.component';
import { VerifyComponent } from './views/verify/verify.component';

@Component({
  selector: 'csv-app',
  imports: [AdminComponent, VerifyComponent],
  templateUrl: './app.component.html',
})
export class AppComponent {
  private readonly api = inject(CsvApiService);
  private readonly admin = viewChild.required(AdminComponent);
  readonly view = signal<'verify' | 'admin'>('verify');
  readonly session = signal<CsvSession | null>(null);
  readonly sessionError = signal('');

  constructor() {
    void this.refreshSession();
  }

  async openAdmin() {
    this.view.set('admin');
    if (this.session()?.admin) await this.admin().loadDocuments();
  }

  async refreshSession() {
    this.session.set(null);
    this.sessionError.set('');
    try {
      this.session.set(await this.api.session());
    } catch {
      this.sessionError.set('No se pudo conectar con Laravel. Comprueba que el servidor local esté abierto.');
    }
  }
}
