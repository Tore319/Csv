import { Component, inject, input, signal } from '@angular/core';
import type { CsvVerification } from '../../models/csv.models';
import { CsvApiService } from '../../services/csv-api.service';
import { apiErrorMessage } from '../../utils/api-error-message';
import { savePdf } from '../../utils/save-pdf';

@Component({
  selector: 'csv-verify',
  templateUrl: './verify.component.html',
})
export class VerifyComponent {
  private readonly api = inject(CsvApiService);
  readonly active = input.required<boolean>();
  readonly sessionReady = input.required<boolean>();
  readonly sessionError = input.required<string>();
  readonly result = signal<CsvVerification | null>(null);
  readonly verificationError = signal('');
  readonly loading = signal(false);

  async verify(event: SubmitEvent, code: string) {
    event.preventDefault();
    this.loading.set(true);
    this.result.set(null);
    this.verificationError.set('');
    try {
      this.result.set(await this.api.verify(code));
    } catch (error) {
      this.verificationError.set(apiErrorMessage(error, 'No se encontró un documento para este código.'));
    } finally {
      this.loading.set(false);
    }
  }

  async download(code: string) {
    this.verificationError.set('');
    try {
      savePdf(await this.api.download(code));
    } catch (error) {
      this.verificationError.set(apiErrorMessage(error, 'No se pudo descargar el documento.'));
    }
  }
}
