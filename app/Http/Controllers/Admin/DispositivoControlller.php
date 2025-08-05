<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Repositories\DispositivoRepository;
use Inertia\Inertia;
use App\Models\Dispositivo;
use App\Http\Requests\DispositivoRequest;
use App\Repositories\SillaRepository;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class DispositivoControlller extends Controller
{
    private $dispositivoRepository,$sillaRepository;
    public function __construct(DispositivoRepository $dispositivoRepository, SillaRepository $sillaRepository)
    {
        $this->middleware('auth:sanctum');
        $this->middleware('admin');
        $this->dispositivoRepository = $dispositivoRepository;
        $this->sillaRepository= $sillaRepository;

    }

    public function index(){

        return Inertia::render('Admin/Dispositivo/index',['lista'=>$this->dispositivoRepository->allp()]);
    }

    public function listar(){

        return Inertia::render('Admin/Dispositivo/index',[]);
    }

    public function paginar(Request $request)
    {
            $query = $this->dispositivoRepository->obtenerTodos();
            $resultados = $this->filtrarPaginadoQuery(
                $request,
                $query
            );
            $listaExcel =  $resultados->getCollection()->toArray();

            /*$resultados = $this->mesaRepository->allp();
            $listaExcel =  $resultados->items();*/
            return response()->json(
                [
                    'data' =>  $resultados,
                    'listaExcel' => $listaExcel
                ]
            );

    }
    public function create()
    {
        return Inertia::render('Admin/Dispositivo/nuevo');
    }
    public function store(DispositivoRequest $request)
    {
        $item= new Dispositivo();
        $item->codigo_dispositivo = $request->codigo_dispositivo;
        $item->nombre = $request->nombre;
        $item->save();
        return to_route('dispositivo.listar');
    }
    public function edit($slug)
    {
        $dispositivo= $this->dispositivoRepository->first_slug($slug);
        return Inertia::render('Admin/Dispositivo/editar',['dispositivo'=>$dispositivo]);
    }
    public function update(DispositivoRequest $request)
    {

         DB::beginTransaction();
     try{

          

                $item= Dispositivo::find($request->id);
                $item->codigo_dispositivo = $request->codigo_dispositivo;
                $item->nombre = $request->nombre;
                //$item->update();
                 $this->dispositivoRepository->update($item);
            DB::commit();

        return to_route('dispositivo.listar');
        


     }catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }

    
    }
    public function delete(Request $request)
    {


          DB::beginTransaction();
     try{


        $item= $this->dispositivoRepository->first_key($request->id);
        $item_silla= $this->sillaRepository->first_codigo('dispositivo_id',$item->id);

        $item_silla->dispositivo_id=null;
        $item_silla->update();

        $item->vinculado = 0;
        $item->estado = 'inactivo';
       // $item->update();
          $this->dispositivoRepository->update($item);
       DB::commit();

        return to_route('dispositivo.listar');


         }catch (\Throwable $th) {
            DB::rollBack();
            return response()->json([
                'estatus' => 'error',
                'code' => 500,
                'error' => 'Ocurrió un error',
                'message' => $th->getMessage()
            ], 500);
        }


    }

    public function desvincular_dispositivo(Request $request){
        $item= $this->dispositivoRepository->first_key($request->id);
        $item->vinculado = 0;
        $item->mesa_id = NULL;
        $item->update();
        return to_route('dispositivo.listar');

    }
    public function get_inactivo(){
        return Inertia::render('Admin/Dispositivo/Partials/dispositivoInactivo',['lista'=>$this->dispositivoRepository->all_inactive_p()]);
    }
    public function activate(Request $request){

        $item= Dispositivo::find($request->id);
        $item->estado= 'activo';
        $item->vinculado = 0;
        $item->mesa_id = NULL;
        $item->update();
        return to_route('dispositivo.listar');

    }


}
