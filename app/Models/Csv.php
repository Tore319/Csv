<?php

namespace App\Models;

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

    public function documentDisk(): string
    {
        return str_starts_with($this->archivo, 'csv-private/') ? 'local' : 'public';
    }
}
