<?php

namespace Tests\Feature;

use App\Models\Csv;
use App\Models\User;
use App\Mail\CreateMail;
use App\Services\CsvDocuments;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CsvApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_issues_a_private_pdf_that_can_be_verified_and_revoked(): void
    {
        Storage::fake('local');
        Mail::fake();
        $admin = User::factory()->create(['rol' => 'admin']);
        $pdf = new \FPDF;
        $pdf->AddPage();
        $pdf->SetFont('Arial', size: 12);
        $pdf->Cell(0, 10, 'Documento ficticio');
        $contents = $pdf->Output('S');

        $payload = [
            'correo' => 'persona@example.test',
            'tipoDocumento' => Csv::DOCUMENT_TYPES[0],
        ];
        $issued = $this->actingAs($admin)->post('/api/csv/documents', [
            ...$payload, 'archivo' => UploadedFile::fake()->createWithContent('prueba.pdf', $contents),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonMissingPath('correo')->json();

        $record = Csv::findOrFail($issued['id']);
        $this->assertSame($admin->id, $record->issued_by);
        $this->assertNull($record->correo);
        $this->assertNull($record->DNI);
        Mail::assertSent(CreateMail::class, fn ($mail) => $mail->hasTo('persona@example.test'));
        Storage::disk('local')->assertExists($record->archivo);
        $notice = (new CreateMail($record))->render();
        $this->assertStringContainsString($issued['code'], $notice);
        $this->assertStringContainsString(route('csv.app'), $notice);
        $this->post('/api/csv/documents', [
            ...$payload, 'archivo' => UploadedFile::fake()->createWithContent('repetido.pdf', $contents),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('archivo');

        $this->postJson('/api/csv/verify', ['code' => strtolower($issued['code'])])
            ->assertOk()->assertJsonPath('code', $issued['code'])
            ->assertJsonMissingPath('nombre')->assertJsonMissingPath('DNI')->assertJsonMissingPath('archivo');
        $this->postJson('/api/csv/download', ['code' => $issued['code']])
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->deleteJson('/api/csv/documents/'.$record->id)->assertNoContent();
        Storage::disk('local')->assertMissing($record->archivo);
        $revoked = $record->refresh();
        $this->assertSame($admin->id, $revoked->revoked_by);
        $this->assertNotNull($revoked->revoked_at);
        $this->assertNull($revoked->archivo);
        $this->getJson('/api/csv/documents')->assertJsonCount(0, 'data');
        $this->postJson('/api/csv/verify', ['code' => $issued['code']])->assertNotFound();
        $this->postJson('/api/csv/download', ['code' => $issued['code']])->assertNotFound();

        $reissued = $this->post('/api/csv/documents', [
            ...$payload, 'archivo' => UploadedFile::fake()->createWithContent('prueba.pdf', $contents),
        ], ['Accept' => 'application/json'])->assertCreated()->json();
        $this->assertNotSame($issued['code'], $reissued['code']);
    }

    public function test_database_rejects_duplicate_active_hash_and_reused_code(): void
    {
        $record = new Csv;
        $record->forceFill(['hash' => 'test-hash', 'active_hash' => 'test-hash', 'csv' => 'CSV-FIXTURE'])->save();
        foreach ([
            ['active_hash' => 'test-hash', 'csv' => 'CSV-OTHER'],
            ['active_hash' => 'other-hash', 'csv' => 'CSV-FIXTURE'],
        ] as $values) {
            try {
                (new Csv)->forceFill(['hash' => $values['active_hash'], ...$values])->save();
                $this->fail('The database accepted a duplicate.');
            } catch (UniqueConstraintViolationException) {
                $this->assertDatabaseCount('csvs', 1);
            }
        }
    }

    public function test_failed_revoked_file_cleanup_can_be_retried(): void
    {
        $admin = User::factory()->create(['rol' => 'admin']);
        $disk = Storage::fake('local');
        $path = 'csv-private/fixture.pdf';
        $disk->put($path, 'ficticio');
        $record = new Csv;
        $record->forceFill(['hash' => 'test-hash', 'active_hash' => 'test-hash',
            'csv' => 'CSV-FIXTURE', 'archivo' => $path])->save();
        $failedDisk = \Mockery::mock(FilesystemAdapter::class);
        $failedDisk->shouldReceive('delete')->with($path)->once()->andReturn(false);
        $failedDisk->shouldReceive('exists')->with($path)->once()->andReturn(true);
        Storage::set('local', $failedDisk);

        $this->actingAs($admin)->deleteJson('/api/csv/documents/'.$record->id)->assertNoContent();
        $this->postJson('/api/csv/verify', ['code' => 'CSV-FIXTURE'])->assertNotFound();
        $this->assertSame($path, $record->refresh()->archivo);

        Storage::set('local', $disk);
        $this->artisan('csv:files', ['--retry' => true])->assertSuccessful();
        $disk->assertMissing($path);
        $this->assertNull($record->refresh()->archivo);
    }

    public function test_legacy_pdf_moves_to_private_storage_and_keeps_its_code(): void
    {
        $legacy = Storage::fake('public');
        $private = Storage::fake('local');
        $legacy->put('csv/fixture.pdf', 'ficticio');
        $record = new Csv;
        $record->forceFill(['hash' => 'legacy-hash', 'active_hash' => 'legacy-hash',
            'csv' => 'LEGACY-FIXTURE', 'archivo' => 'csv/fixture.pdf'])->save();

        $this->artisan('csv:files', ['--migrate-legacy' => true])->assertSuccessful();
        $legacy->assertMissing('csv/fixture.pdf');
        $private->assertExists($record->refresh()->archivo);
        $this->assertSame('ficticio', $private->get($record->archivo));
        $this->postJson('/api/csv/verify', ['code' => 'LEGACY-FIXTURE'])->assertOk();
    }

    public function test_a_non_admin_cannot_manage_documents(): void
    {
        $this->getJson('/api/csv/documents')->assertUnauthorized();
        $this->actingAs(User::factory()->create(['rol' => 'user']));
        $this->getJson('/api/csv/documents')->assertForbidden();
        $this->postJson('/api/csv/documents')->assertForbidden();
        $this->deleteJson('/api/csv/documents/1')->assertForbidden();
        $this->get('/api/csv/documents')->assertForbidden()->assertHeader('Content-Type', 'application/json');
    }

    public function test_admin_can_sign_in_and_out_through_the_api(): void
    {
        $admin = User::factory()->create(['rol' => 'admin']);
        $this->postJson('/api/csv/session', ['email' => $admin->email, 'password' => 'password'])
            ->assertOk()->assertJsonPath('admin', true);
        $this->getJson('/api/csv/documents')->assertOk();
        $this->deleteJson('/api/csv/session')->assertNoContent();
        $this->getJson('/api/csv/documents')->assertUnauthorized();
    }
}
