import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { firstValueFrom } from 'rxjs';
import type { CsvCredentials, CsvDocument, CsvPage, CsvSession, CsvVerification } from '../models/csv.models';

@Injectable({ providedIn: 'root' })
export class CsvApiService {
  private readonly http = inject(HttpClient);
  private readonly base = '/api/csv';

  session() {
    return firstValueFrom(this.http.get<CsvSession>(`${this.base}/session`));
  }

  login(credentials: CsvCredentials) {
    return firstValueFrom(this.http.post<CsvSession>(`${this.base}/session`, credentials));
  }

  logout() {
    return firstValueFrom(this.http.delete<void>(`${this.base}/session`));
  }

  verify(code: string) {
    return firstValueFrom(this.http.post<CsvVerification>(`${this.base}/verify`, { code }));
  }

  download(code: string) {
    return firstValueFrom(this.http.post(`${this.base}/download`, { code }, { responseType: 'blob' }));
  }

  listDocuments(page: number) {
    return firstValueFrom(this.http.get<CsvPage>(`${this.base}/documents`, { params: { page } }));
  }

  issue(form: FormData) {
    return firstValueFrom(this.http.post<CsvDocument>(`${this.base}/documents`, form));
  }

  revoke(id: number) {
    return firstValueFrom(this.http.delete<void>(`${this.base}/documents/${id}`));
  }
}
