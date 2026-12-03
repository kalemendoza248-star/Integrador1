<?php

// app/Http/Controllers/TrabajadorController.php
namespace App\Http\Controllers;

use App\Models\{User, Trabajador, Restaurante, Locale, PerfilAcceso};
use App\Support\ImageCropper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash, Storage};
use Illuminate\Validation\Rule;

class TrabajadorController extends Controller
{
    public function index()
    {
        $trabajador = auth()->user()?->trabajador;

        $trabajadores = Trabajador::with('user', 'restaurante', 'local')
            ->delUsuario() // adicionado para poder ver solo regstros de trabajadores que tienen usuario en su local y restaurante asignado, si el usuario es superadmin no filtra nada
            ->when($trabajador?->rol !== 'SUPER_ADMIN', fn($query) => $query->whereNotIn('rol', ['SUPER_ADMIN', 'ADMIN']))
            ->when(request('trabajador'), fn($query, $value) => $query->whereHas('user', fn($user) => $user->where('name', 'like', "%{$value}%")->orWhere('email', 'like', "%{$value}%")))
            ->when((int) request('restaurante_id'), fn($query, $value) => $query->where('restaurante_id', $value))
            ->when((int) request('local_id'), fn($query, $value) => $query->where('local_id', $value))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $restaurantes = Restaurante::delUsuario(['id' => 'restaurante_id'])
            ->when($trabajador?->restaurante_id !== null, fn($query) => $query->whereKey($trabajador->restaurante_id))
            ->orderBy('nombre')->get(['id', 'nombre']);

        $roles        = $this->perfilesDisponibles($trabajador);

        $locales      = Locale::delUsuario(['restaurante_id' => 'restaurante_id', 'id' => 'local_id'])
            ->orderBy('nombre')->get(['id', 'nombre', 'restaurante_id']);

        $localFiltrado = (int) request('local_id') ? $locales->firstWhere('id', (int) request('local_id')) : null;

        return view('trabajadores.index', compact('trabajadores', 'restaurantes', 'roles', 'locales', 'localFiltrado'));
    }

    public function create()
    {
        $actor = auth()->user()?->trabajador;

        // Desde un local: "+ Nuevo trabajador" llega con el local ya elegido.
        $nuevo = new Trabajador;
        if ($localId = (int) request('local_id')) {
            $local = Locale::delUsuario(['restaurante_id' => 'restaurante_id', 'id' => 'local_id'])->find($localId);
            if ($local) {
                $nuevo->local_id = $local->id;
                $nuevo->restaurante_id = $local->restaurante_id;
            }
        }

        return view('trabajadores.form', [
            'trabajador' => $nuevo,
            'restaurantes' => Restaurante::delUsuario(['id' => 'restaurante_id'])
                ->orderBy('nombre')
                ->get(['id', 'nombre']),
            'locales' => $this->localesDe($actor?->restaurante_id),
            'perfiles' => $this->perfilesDisponibles($actor),
        ]);
    }

    public function edit(int $trabajador)
    {
        $trabajador = Trabajador::with('user')->delUsuario()->findOrFail($trabajador);
        $actor = auth()->user()?->trabajador;
        $this->assertCanManageWorker($actor, $trabajador);

        return view('trabajadores.form', [
            'trabajador' => $trabajador,
            'restaurantes' => Restaurante::delUsuario(['id' => 'restaurante_id'])->orderBy('nombre')->get(['id', 'nombre']),
            'locales' => $this->localesDe($trabajador->restaurante_id),
            'perfiles' => $this->perfilesDisponibles($actor),
        ]);
    }

    public function locales(Restaurante $restaurante)
    {
        return $this->localesDe($restaurante->id);
    }

    private function localesDe($restauranteId)
    {
        return Locale::delUsuario(['restaurante_id' => 'restaurante_id', 'id' => 'local_id'])
            ->when($restauranteId !== null, fn($query) => $query->where('restaurante_id', $restauranteId))
            ->orderBy('nombre')
            ->get(['id', 'nombre']);
    }

    public function store(Request $request)
    {
        $actor = $request->user()?->trabajador;
        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'email'          => 'required|email|unique:users,email',
            'restaurante_id' => 'required|exists:restaurantes,id',
            'local_id'       => 'required_unless:rol,ADMIN,SUPER_ADMIN|nullable|exists:locales,id',
            'rol'            => ['required', Rule::in($this->rolesAsignables($actor))],
            'puesto'         => 'nullable|string|max:100',
            'telefono'       => 'nullable|string|max:20',
            'imagen'         => 'nullable|image|max:2048',
            'crop_x'        => 'nullable|numeric|min:0',
            'crop_y'        => 'nullable|numeric|min:0',
            'crop_width'    => 'nullable|numeric|min:0',
            'crop_height'   => 'nullable|numeric|min:0',
        ]);

        $this->assertAsignacionAccesible($data['restaurante_id'], $data['local_id'] ?? null);

        $data['imagen_url'] = $request->hasFile('imagen')
            ? ImageCropper::cropAndStore($request->file('imagen'), $request->only(['crop_x', 'crop_y', 'crop_width', 'crop_height']), 'public', 'trabajadores')
            : null;

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name'                 => $data['name'],
                'email'                => $data['email'],
                'password'             => Hash::make('12345678'),
                'must_change_password' => true,
                'email_verified_at'    => now(),
            ]);

            Trabajador::create([
                'user_id'        => $user->id,
                'restaurante_id' => $data['restaurante_id'],
                'local_id'       => $data['local_id'] ?? null,
                'rol'            => $data['rol'],
                'puesto'         => $data['puesto'] ?? null,
                'telefono'       => $data['telefono'] ?? null,
                'activo'         => true,
                'imagen_url'     => $data['imagen_url'],
            ]);
        });

        //return back()->with('status', 'Trabajador creado. Contraseña inicial: 12345678');
        return redirect()->route('trabajadores.index')->with('status', 'Trabajador creado. Contraseña inicial');
    }

    public function update(Request $request, Trabajador $trabajador)
    {
        $trabajador = Trabajador::query()->delUsuario()->findOrFail($trabajador->id);
        $actor = $request->user()?->trabajador;
        $this->assertCanManageWorker($actor, $trabajador);

        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'email'          => 'required|email|unique:users,email,' . $trabajador->user_id,
            'restaurante_id' => 'required|exists:restaurantes,id',
            'local_id'       => 'required_unless:rol,ADMIN,SUPER_ADMIN|nullable|exists:locales,id',
            'rol'            => ['required', Rule::in($this->rolesAsignables($actor))],
            'puesto'         => 'nullable|string|max:100',
            'telefono'       => 'nullable|string|max:20',
            'imagen'         => 'nullable|image|max:2048',
            'crop_x'        => 'nullable|numeric|min:0',
            'crop_y'        => 'nullable|numeric|min:0',
            'crop_width'    => 'nullable|numeric|min:0',
            'crop_height'   => 'nullable|numeric|min:0',
        ]);

        $this->assertAsignacionAccesible($data['restaurante_id'], $data['local_id'] ?? null);

        unset($data['imagen']);
        if ($request->hasFile('imagen')) {
            if ($trabajador->imagen_url) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $trabajador->imagen_url));
            }
            $data['imagen_url'] = ImageCropper::cropAndStore($request->file('imagen'), $request->only(['crop_x', 'crop_y', 'crop_width', 'crop_height']), 'public', 'trabajadores');
        }

        DB::transaction(function () use ($trabajador, $data) {
            $trabajador->user->update(['name' => $data['name'], 'email' => $data['email']]);
            $trabajador->update($data);
        });

        //return back()->with('status', 'Trabajador actualizado.');
        return redirect()->route('trabajadores.index')->with('status', 'Trabajador actualizado.');
    }

    public function resetPassword(Trabajador $trabajador)
    {
        $trabajador = $this->trabajadorAccesible($trabajador);
        $trabajador->user->update([
            'password'             => Hash::make('12345678'),
            'must_change_password' => true,
        ]);
        //return back()->with('status', 'Contraseña reiniciada a 12345678.');
        return redirect()->route('trabajadores.index')->with('status', 'Contraseña reiniciada.');
    }

    public function toggleActivo(Trabajador $trabajador)
    {
        $trabajador = $this->trabajadorAccesible($trabajador);
        DB::transaction(function () use ($trabajador) {
            $trabajador->update(['activo' => !$trabajador->activo]);
            $trabajador->user->update(['email_verified_at' => $trabajador->activo ? now() : null]);
        });
        //return back()->with('status', $trabajador->activo ? 'Desactivado.' : 'Activado.');
        return redirect()->route('trabajadores.index')->with('status', $trabajador->activo ? 'Desactivado.' : 'Activado.');
    }

    public function destroy(Trabajador $trabajador)
    {
        $trabajador = $this->trabajadorAccesible($trabajador);
        DB::transaction(function () use ($trabajador) {
            if ($trabajador->imagen_url) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $trabajador->imagen_url));
            }
            $trabajador->delete();
            $trabajador->user->delete();
        });
        //return back()->with('status', 'Trabajador eliminado.');
        return redirect()->route('trabajadores.index')->with('status', 'Trabajador eliminado.');
    }

    /**
     * Crea un trabajador con rol POS para un local específico.
     */
    public function crearUsuario0ParaLocal(Locale $local): Trabajador
    {
        return DB::transaction(function () use ($local) {
            $user = User::create([
                'name'                 => 'POS ' . ' 1 ' . $local->nombre,
                'email'                => 'pos.' . $local->id . '@local.api',
                'password'             => Hash::make('12345678'), // contraseña fija inicial
                'must_change_password' => false,
                'email_verified_at'    => now(),
            ]);

            return Trabajador::create([
                'user_id'        => $user->id,
                'restaurante_id' => $local->restaurante_id,
                'local_id'       => $local->id,
                'rol'            => 'POS',
                'puesto'         => 'POS',
                'activo'         => true,
            ]);
        });
    }

    private function perfilesDisponibles($actor)
    {
        return PerfilAcceso::query()
            ->when($actor?->rol !== 'SUPER_ADMIN', fn($query) => $query->whereNotIn('perfil', ['SUPER_ADMIN', 'ADMIN']))
            ->orderBy('id')
            ->get(['perfil']);
    }

    private function rolesAsignables($actor): array
    {
        return $this->perfilesDisponibles($actor)->pluck('perfil')->all();
    }

    private function assertAsignacionAccesible(int $restauranteId, ?int $localId): void
    {
        abort_unless(
            Restaurante::delUsuario(['id' => 'restaurante_id'])->whereKey($restauranteId)->exists(),
            403
        );

        if ($localId !== null) {
            abort_unless(
                Locale::delUsuario(['restaurante_id' => 'restaurante_id', 'id' => 'local_id'])
                    ->where('restaurante_id', $restauranteId)
                    ->whereKey($localId)
                    ->exists(),
                403
            );
        }
    }

    private function assertCanManageWorker($actor, Trabajador $target): void
    {
        abort_unless(
            $actor?->rol === 'SUPER_ADMIN'
                || (in_array($actor?->rol, ['ADMIN', 'GERENTE'], true)
                    && ! in_array($target->rol, ['SUPER_ADMIN', 'ADMIN'], true)),
            403
        );
    }

    private function trabajadorAccesible(Trabajador $trabajador): Trabajador
    {
        $trabajador = Trabajador::query()->delUsuario()->findOrFail($trabajador->id);
        $this->assertCanManageWorker(auth()->user()?->trabajador, $trabajador);

        return $trabajador;
    }
}
