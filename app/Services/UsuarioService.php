<?php

namespace App\Services;

use App\Events\IgualarApuestaJugador;
use App\Events\PartidaStart;
use App\Events\PartidaStatusChanged;
use App\Events\PasarTurnoJugador;
use App\Events\SalaListaUpdated;
use App\Utils\RespuestaHelper;
use App\Models\Cartas;
use App\Models\Mesa;
use App\Models\Partida;
use App\Models\CartaPrivada;
use App\Models\User;
use App\Repositories\UsuarioRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Exception;

class UsuarioService extends UsuarioRepository
{
    public function __construct(
        protected  User $usuario,
        protected UsuarioRepository $usuarioRepository
    ) {
        parent::__construct($usuario);
    }

    public function obtenerUsuario($nombreUsuario)
    {
        $usuario = User::where('username', $nombreUsuario)->first();

        if ($usuario == null) {
            return RespuestaHelper::message('error', 200, '', ['usuario' => 'usuario-no-encontrado']);
        }

        return RespuestaHelper::message('success', 200, '', ['usuario' => $usuario->username, 'id' => $usuario->id]);
    }

    public function listarMesas()
    {
        $salas = Mesa::all();
        return RespuestaHelper::message('success', 200, '', ['salas' => $salas]);
    }

    public function listarCartasPartidaJugador($usuarioId)
    {

        $partidas_cartas = CartaPrivada::with('carta')->where('user_id', '=', $usuarioId)->get();
        return RespuestaHelper::message('success', 200, '', ['cartas' => $partidas_cartas]);
    }
    public function obtenerGanador($usuarioId)
    {

        $partidas_cartas = CartaPrivada::with('carta')->where('user_id', '=', $usuarioId)->get();
        return RespuestaHelper::message('success', 200, '', ['cartas' => $partidas_cartas]);
    }

    public function obtenerSala($codigoMesa)
    {
        $sala = Mesa::where('codigo', $codigoMesa)->first();

        if ($sala->sillas->where('estado', 'ocupada')->count() == $sala->capacidad) {
            //disparar evento para indicar que inicie el juego

            event(new PartidaStatusChanged($sala));
        }

        return RespuestaHelper::message('success', 200, '', ['sala' => $sala]);
    }

    public function ingresarSala($usuarioId, $salaId)
    {

        $usuario = User::find($usuarioId);

        $sala = Mesa::find($salaId);
        $usuariosSala = $sala->sillas->where('estado', 'ocupada')->count();
        $salaCapacidad = $sala->capacidad;

        if ($usuariosSala == $salaCapacidad) {
            return response()->json(['message' => 'sala-llena']);
        }

        if (!$sala->sillas->contains($usuario->silla)) {
            $sala->jugadores = $sala->jugadores + 1;
            $sala->save();
            ////asignar la silla
            $silla = $sala->sillas->where('estado', 'vacia')->first();
            $silla->user_id = $usuario->id;
            $silla->estado = 'ocupada';
            $silla->save();
        }

        if ($sala->sillas->where('estado', 'ocupada')->count() == $sala->capacidad) {
            //disparar evento para indicar que inicie el juego
            $sala->estado = 'llena';
            $sala->save();
            //event(new PartidaStatusChanged($sala));
        }

        event(new SalaListaUpdated());

        return RespuestaHelper::message('success', 200, 'ingreso-exitoso.', ['data' => null]);
    }


    public function declararGanadorRival($pozo, $jugadorId)
    {

        ////disparar evento declarar ganador

    }

    public function pasarTurno($codigoMesa)
    {
        $sala = Mesa::where("codigo", $codigoMesa)->first();
        event(new PasarTurnoJugador($sala));
    }

    public function igualarApuesta($codigoMesa, $pozo, $apuestaGeneral, $cantidadCartasMesa)
    {
        $sala = Mesa::where("codigo", $codigoMesa)->first();
        //$sala = Sala::where("id", "1")->first();


        $partida = Partida::where('sala_id', $sala->id)->first();
        $cartasPartida = $partida->cartas;
        $cartas = Cartas::all();
        $cartasRevueltas = $cartas->shuffle();

        $noRepetidas = $cartasRevueltas->diff($cartasPartida);

        $sacadas = [];
        if ($cantidadCartasMesa == 0) {
            $aux = $noRepetidas->random(3);
            $partida->cartas()->attach($aux);
            $sacadas = $aux;
        }
        if ($cantidadCartasMesa == 3) {
            ///estamos en el flop
            $aux = $noRepetidas->random(1);
            $partida->cartas()->attach($aux);
            $sacadas = $aux;
        }
        if ($cantidadCartasMesa === 4) {
            ///estamos en el turn
            $aux = $noRepetidas->random(1);
            $partida->cartas()->attach($aux);
            $sacadas = $aux;
        }
        if ($cantidadCartasMesa === 5) {
            ///estamos en el river ya no se sacan cartas colocar logica para definir ganador

        }


        event(new IgualarApuestaJugador($sala, $pozo, $apuestaGeneral, $sacadas));
        //////disparar evento de igualar apuesta




    }

    public function listarCartas()
    {
        $cartas = Cartas::all();

        return RespuestaHelper::message('success', 200, '', ['cartas' => $cartas]);
    }

    public function iniciarJuego($codigoMesa)
    {

        try {
            $sala = Mesa::where("codigo", $codigoMesa)->first();
            $sala->jugadores_listos = $sala->jugadores_listos + 1;
            $sala->save();
            if ($sala->jugadores_listos == $sala->capacidad) {
                $this->comenzarPartida($sala->codigo);
            }

            return RespuestaHelper::message('success', 200, 'jugador confirmado.', ['data' => null]);
        } catch (\Throwable $th) {
            throw new \Exception($th->getMessage());
        }
    }

    private function comenzarPartida($codigo)
    {

        //$sala  = Sala::where('codigo',$codigoSala)->first();
        $sala = Mesa::where("codigo", $codigo)->first();
        //crear la partida
        $partida = Partida::create(
            [
                'estado' => 'en_proceso',
                'descripcion' => 'Partida de la sala ' . $sala->descripcion,
                'sala_id' => $sala->id,
                'monto' => 0,
            ]
        );

        ////obtener jugadores de la sala
        $jugadores = $sala->sillas->where('estado', 'ocupada')->pluck('user_id');

        ////asignar jugadores a la partida
        $partida->users()->attach($jugadores);



        ////disparar el evento pa iniciar el ljuego devolviendo las dos cartas

        //return response()->json(['jugadores' => $jugadoresMax]);
        event(new PartidaStart($sala, $partida));
    }

    public function listadoJugadores()
    {
        return $this->usuarioRepository->listadoJugadores();
    }

    // =========================================================
    // Foto de perfil
    // =========================================================

    /**
     * Almacena la nueva foto en storage, elimina la anterior si existe
     * y actualiza profile_photo_path en el modelo User.
     *
     * @return array{foto_url: string}
     * @throws Exception
     */
    public function subirFoto(User $user, UploadedFile $photo): array
    {
        // Eliminar foto anterior si existe
        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        // Guardar nueva foto en storage/app/public/profile-photos/
        $path = $photo->store('profile-photos', 'public');

        if (!$path) {
            throw new Exception('No se pudo almacenar la imagen.');
        }

        $user->profile_photo_path = $path;

        // BaseRepository::update() persiste y registra en bitácora
        $this->usuarioRepository->actualizarFoto($user);

        return [
            'foto_url' => Storage::disk('public')->url($path),
        ];
    }

    /**
     * Elimina la foto del storage y limpia profile_photo_path del usuario.
     *
     * @throws Exception
     */
    public function eliminarFoto(User $user): void
    {
        if (!$user->profile_photo_path) {
            throw new Exception('El usuario no tiene foto de perfil.');
        }

        Storage::disk('public')->delete($user->profile_photo_path);

        $user->profile_photo_path = null;

        // BaseRepository::update() persiste y registra en bitácora
        $this->usuarioRepository->actualizarFoto($user);
    }
}
