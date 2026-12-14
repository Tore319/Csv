<?php

namespace App\Http\Controllers;

use App\Http\Requests\IssueCsvRequest;
use App\Models\Csv;
use App\Services\CsvDocuments;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CsvController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $usuario = Auth::user();

        if(!$usuario || $usuario->rol !== 'admin') {
            return redirect()->route('inicio');
        }

        $csvs = Csv::orderBy('created_at', 'DESC')->paginate(6);
        return view('csv.index', compact('csvs'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $usuario = Auth::user();

        if(!$usuario || $usuario->rol !== 'admin') {
            return redirect()->route('inicio');
        }

        return view('csv.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(IssueCsvRequest $request, CsvDocuments $documents)
    {
        $documents->issue($request->validated());

        return redirect()->route('csv.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {   
        $sql = $request->get('csv');
        $csv = Csv::where('csv', $sql)->first();
        
        if(!$csv) return redirect('/')->with('mensaje', 'No existe CSV');

        return view('csv.show',compact('csv'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Csv $cvc)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Csv $cvc)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id, CsvDocuments $documents)
    {
        Gate::authorize('manage-csv');
        $documents->remove(Csv::findOrFail($id));

        return redirect()->route('csv.index');
    }

    public function search(Request $request)
    {
        $usuario = Auth::user();
        if(!$usuario || $usuario->rol !== 'admin') return redirect('/');

        $csv = $request->get('search');
        $nomApe = explode(' ', $csv);
        $nombre = $nomApe[0] ?? '';
        $apellido = $nomApe[1] ?? '';
        $query = Csv::query();

        $query->where(function($q) use ($csv){
            $q->where('correo', 'like', '%' . $csv . '%')
            ->orwhere('nombre', 'like', '%' . $csv . '%')
            ->orwhere('apellidos', 'like', '%' . $csv . '%')
            ->orWhere('DNI', 'like', '%' . $csv . '%')
            ->orWhere('csv', 'like', '%' . $csv . '%')
            ->orWhere('tipo_documento', 'like', '%' . $csv . '%');
        });

        $csvs = $query->orderBy('created_at', 'DESC')->paginate(6);
        $query2 = Csv::where('nombre', 'like', '%' . $nombre . '%')
             ->where('apellidos', 'like', '%' . $apellido . '%')
             ->orderBy('created_at', 'DESC')
             ->paginate(6);

        if(count($csvs) < 1 && count($query2) < 1) return redirect()->route('csv.index')->with('mensaje', 'Archivo no encontrado');
        else if(count($query2) > 0) $csvs = $query2;

        return view('csv.search',compact('csvs'));
    }

    // public function download(Csv $csv)
    // {
    //     $path = storage_path('app/public/' . $csv->archivo);

    //     if (!file_exists($path)) {
    //         abort(404, 'Archivo no encontrado');
    //     }

    //     return response()->download($path, '', [
    //         'Content-Type' => 'application/pdf'
    //     ]);
    // }
}
