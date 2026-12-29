<?php

namespace App\Console\Commands;

use App\Models\Csv;
use App\Services\CsvDocuments;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class AuditCsvFiles extends Command
{
    protected $signature = 'csv:files
        {--retry : Reintenta retirar los PDF revocados}
        {--migrate-legacy : Traslada los PDF históricos activos al disco privado}';

    protected $description = 'Comprueba la correspondencia entre registros CSV y PDF';

    public function handle(CsvDocuments $documents): int
    {
        $references = ['local' => [], 'public' => []];
        $missing = $pending = $legacy = $failures = 0;

        foreach (Csv::whereNotNull('archivo')->lazyById() as $document) {
            if ($document->revoked_at && $this->option('retry')) {
                if ($documents->cleanRevokedFile($document)) {
                    continue;
                }
                $failures++;
            }

            if ($document->csv && ! $document->revoked_at
                && $document->documentDisk() === 'public' && $this->option('migrate-legacy')) {
                if (! $documents->moveLegacyFile($document)) {
                    $failures++;
                }
                $document->refresh();
            }

            $disk = $document->documentDisk();
            $references[$disk][$document->archivo] = true;
            if ($document->revoked_at) {
                $pending++;
            } elseif ($document->csv) {
                $legacy += (int) ($disk === 'public');
                $missing += (int) ! Storage::disk($disk)->exists($document->archivo);
            }
        }

        $orphans = 0;
        foreach ($references as $disk => $paths) {
            $files = Storage::disk($disk)->allFiles($disk === 'local' ? 'csv-private' : '');
            foreach ($files as $file) {
                if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'pdf' && ! isset($paths[$file])) {
                    $orphans++;
                }
            }
        }

        $this->table(['Comprobación', 'Total'], [
            ['Activos sin PDF', $missing],
            ['Activos en disco histórico', $legacy],
            ['Revocados con limpieza pendiente', $pending],
            ['PDF sin registro', $orphans],
            ['Operaciones que fallaron', $failures],
        ]);

        return $missing || $pending || $orphans || $failures ? self::FAILURE : self::SUCCESS;
    }
}
