export type CsvSession = {
  admin: boolean;
  types: string[];
};

export type CsvVerification = {
  code: string;
  type: string;
  issuedAt: string;
};

export type CsvDocument = CsvVerification & { id: number };

export type CsvPage = {
  data: CsvDocument[];
  current_page: number;
  last_page: number;
};

export type CsvCredentials = {
  email: string;
  password: string;
};
