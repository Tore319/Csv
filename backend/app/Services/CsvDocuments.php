<?php

namespace App\Services;

use App\Mail\CreateMail;
use App\Models\Csv;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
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
    public function issue(array $data, User $issuer): Csv
    {
        $source = $data['archivo']->getPathname();
        $hash = hash_file('sha256', $source);
        $legacyDigest = sha1_file($source);
        if ($hash === false || $legacyDigest === false) {
            throw ValidationException::withMessages(['archivo' => 'No se pudo leer el PDF.']);
        }
        $legacyHash = substr($legacyDigest, 0, 21);
        if (Csv::whereIn('active_hash', [$hash, $legacyHash])->exists()) {
            throw $this->duplicateDocument();
        }

        $document = new Csv;
        $document->forceFill([
            'hash' => $hash,
            'active_hash' => $hash,
            'csv' => 'CSV-'.Str::upper(Str::random(24)),
            'issued_by' => $issuer->getKey(),
            'tipo_documento' => $data['tipoDocumento'],
            'archivo' => 'csv-private/'.Str::uuid().'.pdf',
        ]);

        $disk = Storage::disk('local');
        if (! $disk->put($document->archivo, $this->stampPdf($source, $document->csv))) {
            throw new RuntimeException('No se pudo guardar el documento.');
        }

        try {
            $document->save();
        } catch (Throwable $exception) {
            if (! $disk->delete($document->archivo)) {
                Log::warning('Quedó pendiente la limpieza de un documento CSV cuya emisión falló.');
            }
            if ($exception instanceof UniqueConstraintViolationException
                && Csv::where('active_hash', $hash)->exists()) {
                throw $this->duplicateDocument();
            }
            throw $exception;
        }

        try {
            Mail::to($data['correo'])->send(new CreateMail($document));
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

        return Csv::active()->where('csv', $code)->firstOrFail();
    }

    public function file(Csv $document)
    {
        $disk = Storage::disk($document->documentDisk());
        abort_unless($document->archivo && $disk->exists($document->archivo), 404);

        return $disk->response($document->archivo, 'documento-csv.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function revoke(Csv $document, User $revoker): void
    {
        Csv::active()->whereKey($document->getKey())->update([
            'revoked_at' => now(),
            'revoked_by' => $revoker->getKey(),
            'active_hash' => null,
        ]);

        if (! $this->cleanRevokedFile($document->refresh())) {
            Log::warning('Quedó pendiente la limpieza de un documento CSV revocado.');
        }
    }

    public function cleanRevokedFile(Csv $document): bool
    {
        if (! $document->revoked_at || $document->archivo === null) {
            return true;
        }

        $disk = Storage::disk($document->documentDisk());
        $shared = Csv::whereNull('revoked_at')->where('archivo', $document->archivo)->exists();
        if (! $shared && ! $disk->delete($document->archivo) && $disk->exists($document->archivo)) {
            return false;
        }

        $document->forceFill(['archivo' => null])->save();

        return true;
    }

    public function moveLegacyFile(Csv $document): bool
    {
        $source = Storage::disk('public');
        $target = Storage::disk('local');
        $oldPath = $document->archivo;
        $newPath = 'csv-private/'.Str::uuid().'.pdf';

        if (! $oldPath || ! $source->exists($oldPath)) {
            return false;
        }

        $stream = $source->readStream($oldPath);
        if (! is_resource($stream)) {
            return false;
        }
        try {
            $written = $target->put($newPath, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $sourceDigest = $written ? @hash_file('sha256', $source->path($oldPath)) : false;
        if ($sourceDigest === false || $sourceDigest !== @hash_file('sha256', $target->path($newPath))) {
            $target->delete($newPath);

            return false;
        }

        try {
            $updated = Csv::active()->whereKey($document->getKey())->where('archivo', $oldPath)
                ->update(['archivo' => $newPath]);
        } catch (Throwable $exception) {
            $target->delete($newPath);
            throw $exception;
        }

        if (! $updated) {
            $target->delete($newPath);

            return false;
        }

        return Csv::where('archivo', $oldPath)->exists()
            || $source->delete($oldPath)
            || ! $source->exists($oldPath);
    }

    private function duplicateDocument(): ValidationException
    {
        return ValidationException::withMessages(['archivo' => 'Este archivo ya tiene un código CSV.']);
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
