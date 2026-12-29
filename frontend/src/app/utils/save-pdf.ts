export function savePdf(file: Blob) {
  const url = URL.createObjectURL(file);
  const link = document.createElement('a');
  link.href = url;
  link.download = 'documento-csv.pdf';
  link.click();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}
