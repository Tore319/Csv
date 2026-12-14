<?php

namespace App\Services;

use App\Mail\CreateMail;
use App\Models\Csv;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\PdfParserException;
use setasign\Fpdi\PdfReader\PdfReaderException;
use Throwable;

class CsvDocuments
{
    public function issue(array $data): Csv
    {
        $source = $data['archivo']->getPathname();
        $hash = hash_file('sha256', $source);
        $legacyDigest = sha1_file($source);
        if ($hash === false || $legacyDigest === false) {
            throw ValidationException::withMessages(['archivo' => 'No se pudo leer el PDF.']);
        }
        $legacyHash = substr($legacyDigest, 0, 21);
        if (Csv::whereIn('hash', [$hash, $legacyHash])->exists()) {
            throw ValidationException::withMessages(['archivo' => 'Este archivo ya tiene un código CSV.']);
        }

        $document = new Csv;
        $document->forceFill([
            'hash' => $hash,
            'csv' => 'CSV-'.Str::upper(Str::random(24)),
            'DNI' => $data['dni'],
            'nombre' => $data['nombre'],
            'apellidos' => $data['apellidos'],
            'correo' => $data['correo'],
            'tipo_documento' => $data['tipoDocumento'],
            'archivo' => 'csv-private/'.Str::uuid().'.pdf',
        ]);

        $disk = Storage::disk($document->documentDisk());
        if (! $disk->put($document->archivo, $this->stampPdf($source, $document->csv))) {
            throw new RuntimeException('No se pudo guardar el documento.');
        }

        try {
            $document->save();
        } catch (Throwable $exception) {
            $disk->delete($document->archivo);
            throw $exception;
        }

        try {
            Mail::to($document->correo)->send(new CreateMail($document));
        } catch (\Exception) {
            Log::warning('No se pudo enviar el aviso de emisión de CSV.');
        }

        return $document;
    }

    public function find(string $code): Csv
    {
        $code = trim($code);
        if (str_starts_with(strtoupper($code), 'CSV-')) {
            $code = strtoupper($code);
        }

        return Csv::where('csv', $code)->firstOrFail();
    }

    public function file(Csv $document)
    {
        $disk = Storage::disk($document->documentDisk());
        abort_unless($disk->exists($document->archivo), 404);

        return $disk->response($document->archivo, 'documento-csv.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function remove(Csv $document): void
    {
        $document->delete();
        $disk = Storage::disk($document->documentDisk());
        if ($disk->exists($document->archivo) && ! $disk->delete($document->archivo)) {
            Log::warning('Quedó pendiente la limpieza de un documento CSV revocado.');
        }
    }

    private function stampPdf(string $source, string $code): string
    {
        try {
            $pdf = new Fpdi;
            $pages = $pdf->setSourceFile($source);
            if ($pages < 1 || $pages > 50) {
                throw ValidationException::withMessages(['archivo' => 'El PDF debe contener entre 1 y 50 páginas.']);
            }

            for ($page = 1; $page <= $pages; $page++) {
                $template = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($template);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($template);
                $pdf->SetFont('Arial', 'B', 8);
                $pdf->SetTextColor(130, 32, 34);
                $pdf->SetFillColor(255, 255, 255);
                $pdf->SetXY(6, max(0, $size['height'] - 9));
                $pdf->Cell($pdf->GetStringWidth('CSV: '.$code) + 3, 5, 'CSV: '.$code, fill: true);
            }

            return $pdf->Output('S');
        } catch (PdfParserException|PdfReaderException) {
            throw ValidationException::withMessages(['archivo' => 'El PDF está dañado o usa un formato no compatible.']);
        }
    }
}
