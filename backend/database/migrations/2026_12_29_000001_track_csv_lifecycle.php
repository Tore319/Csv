<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $issued = DB::table('csvs')->whereNotNull('csv');
        if ((clone $issued)->groupBy('csv')->havingRaw('COUNT(*) > 1')->exists()
            || (clone $issued)->groupBy('hash')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Hay códigos o huellas duplicados. Revisa los registros antes de migrar.');
        }

        Schema::table('csvs', function (Blueprint $table) {
            $table->string('DNI')->nullable()->change();
            $table->string('nombre')->nullable()->change();
            $table->string('apellidos')->nullable()->change();
            $table->string('correo')->nullable()->change();
            $table->string('archivo')->nullable()->change();
            $table->string('active_hash')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->unique('csv');
            $table->unique('active_hash');
        });

        $issued->update(['active_hash' => DB::raw('hash')]);
    }

    public function down(): void
    {
        if (DB::table('csvs')->whereNotNull('revoked_at')->exists()
            || DB::table('csvs')->where(function ($query) {
                $query->whereNull('DNI')->orWhereNull('nombre')->orWhereNull('apellidos')
                    ->orWhereNull('correo')->orWhereNull('archivo');
            })->exists()) {
            throw new RuntimeException('Restaura la copia previa a la migración para conservar los registros y su historial.');
        }

        Schema::table('csvs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('issued_by');
            $table->dropConstrainedForeignId('revoked_by');
            $table->dropUnique(['csv']);
            $table->dropUnique(['active_hash']);
            $table->dropColumn(['active_hash', 'revoked_at']);
        });

        Schema::table('csvs', function (Blueprint $table) {
            $table->string('DNI')->nullable(false)->change();
            $table->string('nombre')->nullable(false)->change();
            $table->string('apellidos')->nullable(false)->change();
            $table->string('correo')->nullable(false)->change();
            $table->string('archivo')->nullable(false)->change();
        });
    }
};
