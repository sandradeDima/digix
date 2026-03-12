<?php

namespace App\Repositories;

use App\Models\User;

class UsuarioRepository extends BaseRepository
{
    public function __construct(User $user)
    {
        parent::__construct($user);
    }

    public function allp()
    {
        return $this->model->active()->jugador()
            ->orderBy('created_at', 'desc')
            ->paginate(10);
    }
    public function obtenerTodos()
    {
        return $this->model->active()->jugador()
            ->orderBy('created_at', 'desc');
    }
    public function all_sp()
    {
        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function allFiltro($filtro)
    {
        return $this->model->active()
            ->orderBy('created_at', 'desc')
            ->where('nombre', 'LIKE', "%$filtro%")
            ->paginate(10);
    }


    public function all()
    {
        return $this->model->active()
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function listarTransacciones($usuarioId)
    {
        return User::where('id', '=', $usuarioId)->withSum('saldo', 'saldo')
            ->with(['transacciones' => function ($query) {
            $query->orderBy('fecha_transaccion', 'desc');
        }]);
    }

    public function obtenerTransaccion($usuarioId)
    {
        $user = User::where('id', $usuarioId)
            ->withSum('saldo', 'saldo')
            ->with([
            'transacciones' => function ($query) {
            $query->orderBy('fecha_transaccion', 'desc')
                ->with('motivo');
        },
        ])
            ->first();
        return $user;
    }


    public function listadoJugadores()
    {
        return $this->model->jugador()
            ->with('saldo')
            ->whereHas('jugadores_partidas')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Actualiza la foto de perfil del usuario y registra en bitácora.
     * Delega en BaseRepository::update() para garantizar el log.
     */
    public function actualizarFoto(\App\Models\User $user): \App\Models\User
    {
        /** @var \App\Models\User $updated */
        $updated = $this->update($user);
        return $updated;
    }
}
