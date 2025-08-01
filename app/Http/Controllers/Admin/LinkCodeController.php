<?php

namespace App\Http\Controllers\Admin;

use App\Models\LinkCode;
use App\Http\Controllers\Controller;
use App\Repositories\LinkCodeRepository;
use Illuminate\Http\Request;

class LinkCodeController extends Controller
{



      private $linkCodeRepository ;
    public function __construct(LinkCodeRepository $linkCodeRepository )
    {
     
        $this->linkCodeRepository = $linkCodeRepository;
    }


    public function generate(Request $request)
    {
        $code_device= $request->codigo_dispositivo;
        $code_table = $request->codigo_mesa;
     //   $code = LinkCode::generateCode(3,$code_device,$code_table);
        $code=$this->linkCodeRepository->generateCode(3,$code_device,$code_table);
        return response()->json(['code' => $code]);
    }

    public function verify(Request $request)
    {
        error_log("llega al api de verify");
        $code = $request->input('code');
        $code_device = $request->input('code_device');
        $code_table = $request->input('code_table');
        $isValid = LinkCode::isValidCode($code,$code_device,$code_table);

        if($isValid) {
            return response()->json(['message' => 'Codigo válido']);
        } else {
            return response()->json(['message' => 'Codigo incorrecto o ya ha expirado'], 400);
        }
    }

}
