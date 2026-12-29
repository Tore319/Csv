<?php

namespace Tests\Feature;

use App\Models\Csv;
use App\Models\User;
use App\Mail\CreateMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'dni' => 'TEST-001',
            'nombre' => 'Persona',
            'apellidos' => 'De ejemplo',
            'correo' => 'persona@example.test',
            'tipoDocumento' => Csv::DOCUMENT_TYPES[0],
        ];
        $issued = $this->actingAs($admin)->post('/api/csv/documents', [
            ...$payload, 'archivo' => UploadedFile::fake()->createWithContent('prueba.pdf', $contents),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonMissingPath('correo')->json();

        $record = Csv::findOrFail($issued['id']);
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
        $this->postJson('/api/csv/verify', ['code' => $issued['code']])->assertNotFound();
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
