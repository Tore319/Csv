<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\IssueCsvRequest;
use App\Models\Csv;
use App\Services\CsvDocuments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CsvApiController extends Controller
{
    public function __construct(private CsvDocuments $documents) {}

    public function session(Request $request): JsonResponse
    {
        return response()->json([
            'admin' => $request->user()?->can('manage-csv') ?? false,
            'types' => Csv::DOCUMENT_TYPES,
        ])->header('Cache-Control', 'no-store');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        if (! $request->user()->can('manage-csv')) {
            $this->logout($request);
            abort(403, 'Se necesita una cuenta de administración.');
        }

        return $this->session($request);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function verify(Request $request): JsonResponse
    {
        $document = $this->byCode($request);

        return response()->json([
            'code' => $document->csv,
            'type' => $document->tipo_documento,
            'issuedAt' => $document->created_at?->toDateString(),
        ])->header('Cache-Control', 'no-store');
    }

    public function download(Request $request)
    {
        return $this->documents->file($this->byCode($request));
    }

    public function preview(string $code)
    {
        return $this->documents->file($this->documents->find($code));
    }

    public function index(): JsonResponse
    {
        $documents = Csv::query()->whereNotNull('csv')->latest('id')
            ->paginate(12, ['id', 'csv', 'tipo_documento', 'created_at'])
            ->through(fn (Csv $document) => $this->summary($document));

        return response()->json($documents)->header('Cache-Control', 'no-store');
    }

    public function store(IssueCsvRequest $request): JsonResponse
    {
        return response()->json($this->summary($this->documents->issue($request->validated())), 201)
            ->header('Cache-Control', 'no-store');
    }

    public function destroy(string $id)
    {
        $this->documents->remove(Csv::findOrFail($id));

        return response()->noContent();
    }

    private function byCode(Request $request): Csv
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:64', 'regex:/\A[A-Za-z0-9-]+\z/']]);

        return $this->documents->find($data['code']);
    }

    private function summary(Csv $document): array
    {
        return [
            'id' => $document->id,
            'code' => $document->csv,
            'type' => $document->tipo_documento,
            'issuedAt' => $document->created_at?->toDateString(),
        ];
    }
}
