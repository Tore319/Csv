import { Component, inject, input, output, signal } from '@angular/core';
import type { CsvCredentials, CsvDocument, CsvPage, CsvSession } from '../../models/csv.models';
import { CsvApiService } from '../../services/csv-api.service';
import { apiErrorMessage } from '../../utils/api-error-message';
import { savePdf } from '../../utils/save-pdf';

@Component({
  selector: 'csv-admin',
  templateUrl: './admin.component.html',
})
export class AdminComponent {
  private readonly api = inject(CsvApiService);
  readonly active = input.required<boolean>();
  readonly session = input.required<CsvSession | null>();
  readonly signedIn = output<CsvSession>();
  readonly signedOut = output<void>();
  readonly adminError = signal('');
  readonly adminFeedback = signal('');
  readonly issued = signal('');
  readonly page = signal<CsvPage | null>(null);
  readonly adminBusy = signal(false);

  async login(event: SubmitEvent, credentials: CsvCredentials) {
    event.preventDefault();
    this.adminBusy.set(true);
    this.adminError.set('');
    try {
      this.signedIn.emit(await this.api.login(credentials));
      await this.loadDocuments();
    } catch (error) {
      this.adminError.set(apiErrorMessage(error, 'No se pudo iniciar sesión. Revisa las credenciales.'));
    } finally {
      this.adminBusy.set(false);
    }
  }

  async logout() {
    this.adminBusy.set(true);
    this.adminError.set('');
    this.adminFeedback.set('');
    try {
      await this.api.logout();
      this.page.set(null);
      this.issued.set('');
      this.signedOut.emit();
    } catch (error) {
      this.adminError.set(apiErrorMessage(error, 'No se pudo cerrar la sesión.'));
    } finally {
      this.adminBusy.set(false);
    }
  }

  async loadDocuments(page = 1) {
    try {
      this.page.set(await this.api.listDocuments(page));
    } catch (error) {
      this.adminError.set(apiErrorMessage(error, 'No se pudo cargar el listado.'));
    }
  }

  async issue(event: SubmitEvent) {
    event.preventDefault();
    const form = event.currentTarget as HTMLFormElement;
    this.adminBusy.set(true);
    this.adminError.set('');
    this.adminFeedback.set('');
    this.issued.set('');
    try {
      const record = await this.api.issue(new FormData(form));
      form.reset();
      this.issued.set(record.code);
      await this.loadDocuments();
    } catch (error) {
      this.adminError.set(apiErrorMessage(error, 'No se pudo emitir el código.'));
    } finally {
      this.adminBusy.set(false);
    }
  }

  async download(code: string) {
    this.adminError.set('');
    try {
      savePdf(await this.api.download(code));
    } catch (error) {
      this.adminError.set(apiErrorMessage(error, 'No se pudo descargar el documento.'));
    }
  }

  async revoke(record: CsvDocument) {
    this.adminBusy.set(true);
    this.adminError.set('');
    this.adminFeedback.set('');
    try {
      await this.api.revoke(record.id);
      if (this.issued() === record.code) this.issued.set('');
      this.adminFeedback.set('Código revocado.');
      const current = this.page();
      const previous = current?.data.length === 1 ? current.current_page - 1 : current?.current_page;
      await this.loadDocuments(Math.max(previous ?? 1, 1));
    } catch (error) {
      this.adminError.set(apiErrorMessage(error, 'No se pudo revocar el código.'));
    } finally {
      this.adminBusy.set(false);
    }
  }
}
