<?php

namespace App\Http\Controllers\Admin;

use App\Events\MesaCreated;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Repositories\MesaRepository;
use App\Repositories\DispositivoRepository;
use App\Repositories\SillaRepository;
use Inertia\Inertia;
use App\Models\Mesa;
use App\Models\Silla;
use App\Models\Dispositivo;
use App\Models\User;
use App\Http\Requests\MesaRequest;
use App\Models\UserDispositivo;
use App\Repositories\PartidaRepository;
use Illuminate\Support\Str;

class MesaController extends Controller
{
    private $mesaRepository, $dispositivoRepository,$sillaRepository,$partidaRepository;
    public function __construct(MesaRepository $mesaRepository, DispositivoRepository $dispositivoRepository, SillaRepository $sillaRepository,PartidaRepository $partidaRepository)
    {
        // $this->middleware('auth:sanctum');
        // $this->middleware('admin');
        $this->mesaRepository = $mesaRepository;
        $this->dispositivoRepository= $dispositivoRepository;
        $this->sillaRepository= $sillaRepository;
        $this->partidaRepository= $partidaRepository;

    }
    public function index(){

       // return $this->mesaRepository->allp();
     //  return  $this->partidaRepository->get_partidas_finalizado_grupo_iniciado_mesa(1);

        return Inertia::render('Admin/Mesa/index',['lista'=>$this->mesaRepository->allp()]);
    }
    public function create()
    {
        return Inertia::render('Admin/Mesa/nuevo');
    }
    public function store(MesaRequest $request)
    {
        $item= new Mesa();
        $maxId = Mesa::max('id');
        $item->codigo = 'mesa-'.($maxId+1);
        $item->descripcion = $request->descripcion.' '.($maxId+1);
        $item->max_jugadores = $request->max_jugadores;
        $item->save();
        MesaCreated::dispatch($item);
        for ($i=1; $i < 10 ; $i++) {
            $maxIdS = Silla::max('id');
            Silla::create([
                'nro_silla'=>$i,
                'codigo'=>'S0'.($maxIdS+1),
                'orden' => $i,
                'ganador' => false,
                'estado_silla' => "disponible",
                'mesa_id' => $item->id,
            ]);
        }

        return to_route('mesa.index');

    }
    public function edit($slug)
    {
        $mesa= $this->mesaRepository->first_slug($slug);

        return Inertia::render('Admin/Mesa/editar',['mesa'=>$mesa]);
    }
    public function update(MesaRequest $request)
    {
        $item= Mesa::find($request->id);
        $item->codigo = $request->codigo;
        $item->descripcion = $request->descripcion;
        $item->max_jugadores = $request->max_jugadores;

        $item->straddle = $request->straddle;
        $item->small_blind = $request->small_blind;
        $item->big_blind = $request->big_blind;
        $item->time_bank = $request->time_bank;
        $item->max_time_bank = $request->max_time_bank;
        $item->tiempo_turno = $request->tiempo_turno;

        $item->update();
        return to_route('mesa.index');
    }
    public function delete(Request $request)
    {
        $item= Mesa::find($request->id);
        $item->estado = 'inactivo';
        $item->update();
        return to_route('mesa.index');
    }
    public function mesa_dipositivos($slug){
        $mesa= $this->mesaRepository->first_slug($slug);
        $dispositivos= $this->dispositivoRepository->dispositivo_disponible();
        $device_relacionado = $this->dispositivoRepository->get_relation_id('mesa_id',$mesa->id);

        return Inertia::render('Admin/Mesa/Partials/Mesa_dispositivo',[
            'mesa'=>$mesa,
            'dispositivos'=>$dispositivos,
            'device_relacionado'=>$device_relacionado
        ]);

    }
    public function estore_dispositivo(Request $request){
        $dispositivos= $request->selected_dispositivos;
        $mesa_id= $request->mesa_id;
        foreach ($dispositivos as $valor) {
            $model= $this->dispositivoRepository->first_key($valor);
            $model->mesa_id= $mesa_id;
            $model->vinculado= true;
            $model->update();
        }

        return to_route('mesa.index');
    }
    public function mesa_sillas($slug){
        $mesa= $this->mesaRepository->first_slug($slug);
        $sillas = $this->sillaRepository->get_relation_id('mesa_id',$mesa->id);
        //return $sillas;
        return Inertia::render('Admin/Mesa/Partials/Mesa_silla',[
            'mesa'=>$mesa,
            'lista'=>$sillas,
        ]);
    }
    public function finalizar_grupo(Request $request){
        $partidas = $this->partidaRepository->get_partidas_finalizado_grupo_iniciado_mesa($request->id);
        foreach ($partidas as $key => $value) {
            if($value->estado_partida=='en_espera'){
                $value->estado_partida='cancelado';
            }
            $value->estado_juego= 'finalizado';
            $value->update();
        }
        return to_route('mesa.index');

    }


}
