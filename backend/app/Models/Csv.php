<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Csv extends Model
{
    protected $table = 'csvs';

    public const DOCUMENT_TYPES = [
        'Certificado matricula',
        'Titulo academico',
        'Certificado Digital empresa',
        'Certificado Digital gobierno',
    ];

    protected function casts(): array
    {
        return ['revoked_at' => 'datetime'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotNull('csv')->whereNull('revoked_at');
    }

    public function documentDisk(): string
    {
        return str_starts_with($this->archivo ?? '', 'csv-private/') ? 'local' : 'public';
    }
}
