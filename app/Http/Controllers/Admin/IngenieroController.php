<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\IngenieroRequest;
use App\Models\Ingeniero;
use App\Services\BitacoraService;
use Illuminate\Http\Request;

/** Catalogo de ingenieros de sistemas. */
class IngenieroController extends Controller
{
    public function index(Request $request)
    {
        $ingenieros = Ingeniero::withCount('revisionesAdeudo')
            ->when($request->search, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('nombres', 'ILIKE', "%{$t}%")->orWhere('apellidos', 'ILIKE', "%{$t}%")->orWhere('clave', 'ILIKE', "%{$t}%")))
            ->orderByDesc('activo')->orderBy('nombres')->orderBy('apellidos')
            ->paginate(25)->withQueryString();

        return view('admin.ingenieros.index', compact('ingenieros'));
    }

    public function create()
    {
        return view('admin.ingenieros.form', ['ingeniero' => new Ingeniero(['activo' => true])]);
    }

    public function store(IngenieroRequest $request)
    {
        $ingeniero = Ingeniero::create($request->validated());
        BitacoraService::registrar('ingeniero.creado', $ingeniero);

        return redirect()->route('admin.ingenieros.index')->with('success', "Ingeniero {$ingeniero->nombre_completo} registrado.");
    }

    public function edit(Ingeniero $ingeniero)
    {
        return view('admin.ingenieros.form', compact('ingeniero'));
    }

    public function update(IngenieroRequest $request, Ingeniero $ingeniero)
    {
        $ingeniero->update($request->validated());
        BitacoraService::registrar('ingeniero.actualizado', $ingeniero);

        return redirect()->route('admin.ingenieros.index')->with('success', 'Ingeniero actualizado.');
    }

    /** Si ya firmo revisiones solo se desactiva, para conservar los documentos. */
    public function destroy(Ingeniero $ingeniero)
    {
        if ($ingeniero->revisionesAdeudo()->exists()) {
            $ingeniero->update(['activo' => false]);
            BitacoraService::registrar('ingeniero.desactivado', $ingeniero);

            return redirect()->route('admin.ingenieros.index')->with('success', 'El ingeniero tiene revisiones registradas: se desactivo en lugar de borrarlo.');
        }
        BitacoraService::registrar('ingeniero.eliminado', $ingeniero);
        $ingeniero->delete();

        return redirect()->route('admin.ingenieros.index')->with('success', 'Ingeniero eliminado.');
    }
}
