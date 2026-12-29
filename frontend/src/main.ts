import { HttpClient, HttpErrorResponse, provideHttpClient } from '@angular/common/http';
import { Component, inject, signal } from '@angular/core';
import { bootstrapApplication } from '@angular/platform-browser';
import { firstValueFrom } from 'rxjs';

type Session = { admin: boolean; types: string[] };
type Verification = { code: string; type: string; issuedAt: string };
type Document = Verification & { id: number };
type Page = { data: Document[]; current_page: number; last_page: number };

function message(error: unknown, fallback: string): string {
  if (error instanceof HttpErrorResponse) {
    const errors = error.error?.errors;
    if (errors && typeof errors === 'object') {
      const field = Object.values(errors as Record<string, string[]>)[0]?.[0];
      if (field) return field;
    }
    if (error.status === 401 || error.status === 419) return 'Vuelve a iniciar sesión y repite la operación.';
    if (error.status === 403) return 'Esta operación requiere acceso de administración.';
    if (error.status === 429) return 'Se han realizado demasiados intentos. Prueba dentro de un minuto.';
  }
  return fallback;
}

@Component({ selector: 'csv-app', templateUrl: './app.html' })
class App {
  private readonly http = inject(HttpClient);
  readonly view = signal<'verify' | 'admin'>('verify');
  readonly session = signal<Session | null>(null);
  readonly result = signal<Verification | null>(null);
  readonly verificationError = signal('');
  readonly loading = signal(false);
  readonly adminError = signal('');
  readonly adminFeedback = signal('');
  readonly issued = signal('');
  readonly page = signal<Page | null>(null);
  readonly adminBusy = signal(false);

  constructor() {
    void this.refreshSession();
  }

  async refreshSession() {
    try {
      this.session.set(await firstValueFrom(this.http.get<Session>('/api/csv/session')));
    } catch {
      this.verificationError.set('No se pudo conectar con Laravel. Comprueba que el servidor local esté abierto.');
    }
  }

  async verify(event: SubmitEvent) {
    event.preventDefault();
    const data = new FormData(event.currentTarget as HTMLFormElement);
    this.loading.set(true);
    this.result.set(null);
    this.verificationError.set('');
    try {
      const record = await firstValueFrom(this.http.post<Verification>('/api/csv/verify', { code: data.get('code') }));
      this.result.set(record);
    } catch (error) {
      this.verificationError.set(message(error, 'No se encontró un documento para este código.'));
    } finally {
      this.loading.set(false);
    }
  }

  async download(code: string) {
    const feedback = this.view() === 'admin' ? this.adminError : this.verificationError;
    feedback.set('');
    try {
      const file = await firstValueFrom(this.http.post('/api/csv/download', { code }, { responseType: 'blob' }));
      const url = URL.createObjectURL(file);
      const link = document.createElement('a');
      link.href = url;
      link.download = 'documento-csv.pdf';
      link.click();
      setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (error) {
      feedback.set(message(error, 'No se pudo descargar el documento.'));
    }
  }

  async openAdmin() {
    this.view.set('admin');
    if (this.session()?.admin) await this.loadDocuments();
  }

  async login(event: SubmitEvent) {
    event.preventDefault();
    const data = new FormData(event.currentTarget as HTMLFormElement);
    this.adminBusy.set(true);
    this.adminError.set('');
    try {
      this.session.set(await firstValueFrom(this.http.post<Session>('/api/csv/session', Object.fromEntries(data))));
      await this.loadDocuments();
    } catch (error) {
      this.adminError.set(message(error, 'No se pudo iniciar sesión. Revisa las credenciales.'));
    } finally {
      this.adminBusy.set(false);
    }
  }

  async logout() {
    this.adminError.set('');
    this.adminFeedback.set('');
    try {
      await firstValueFrom(this.http.delete('/api/csv/session'));
      this.page.set(null);
      this.issued.set('');
      await this.refreshSession();
    } catch (error) {
      this.adminError.set(message(error, 'No se pudo cerrar la sesión.'));
    }
  }

  async loadDocuments(page = 1) {
    try {
      this.page.set(await firstValueFrom(this.http.get<Page>('/api/csv/documents', { params: { page } })));
    } catch (error) {
      this.adminError.set(message(error, 'No se pudo cargar el listado.'));
    }
  }

  async issue(event: SubmitEvent) {
    event.preventDefault();
    const form = event.currentTarget as HTMLFormElement;
    const data = new FormData(form);
    this.adminBusy.set(true);
    this.adminError.set('');
    this.adminFeedback.set('');
    this.issued.set('');
    try {
      const record = await firstValueFrom(this.http.post<Document>('/api/csv/documents', data));
      form.reset();
      this.issued.set(record.code);
      await this.loadDocuments();
    } catch (error) {
      this.adminError.set(message(error, 'No se pudo emitir el código.'));
    } finally {
      this.adminBusy.set(false);
    }
  }

  async revoke(record: Document) {
    this.adminBusy.set(true);
    this.adminError.set('');
    this.adminFeedback.set('');
    try {
      await firstValueFrom(this.http.delete(`/api/csv/documents/${record.id}`));
      if (this.issued() === record.code) this.issued.set('');
      this.adminFeedback.set('Código revocado.');
      const current = this.page();
      const previous = current?.data.length === 1 ? current.current_page - 1 : current?.current_page;
      await this.loadDocuments(Math.max(previous ?? 1, 1));
    } catch (error) {
      this.adminError.set(message(error, 'No se pudo revocar el código.'));
    } finally {
      this.adminBusy.set(false);
    }
  }
}

bootstrapApplication(App, { providers: [provideHttpClient()] }).catch(console.error);
