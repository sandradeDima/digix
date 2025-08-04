<?php

namespace App\Http\Requests;

use App\Models\Configuraciones;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class MonedaPredefinidaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

   

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
         $actual = $this->input('actual');
        $opuesto = $this->input('opuesto');
        $ingresoRetiro = $this->boolean('ingreso_retiro'); 
        $id = $this->input('id');
        $tipo = $this->input('tipo');

        $debeValidar = (
            !$ingresoRetiro ||
            $actual === 'registrar_actual' ||
            ($actual === 'no_registrar_actual' && $opuesto === 'no_registrar_opuesto')
        );

        if (!$debeValidar) {
            return [];
        }

        //   configuración del tope
        $config = Configuraciones::active()->first();
        $montoTope = $config?->monto_ficha_tope;

        $montoRules = [
            'required',
            'integer',
            'min:1',
            Rule::unique('monedas_predefinidas', 'monto')
                ->ignore($id)
                ->where(function ($query) use ($tipo) {
                    return $query->where('tipo', $tipo)
                                 ->where('estado', 'activo');
                }),
        ];

        if ($montoTope !== null) {
            $montoRules[] = 'max:' . $montoTope;
        }

        return [
            'monto' => $montoRules,
            'tipo' => ['required', 'in:ingreso,retiro'],
            'color' => [
                'required',
                'string',
                Rule::unique('monedas_predefinidas', 'color')
                    ->ignore($id)
                    ->where(function ($query) use ($tipo) {
                        return $query->where('tipo', $tipo)
                                     ->where('estado', 'activo');
                    }),
            ],
        ];
    }

    public function messages(): array
    {
        return [
           
            'monto.required' => 'El campo monto es obligatorio.',
            'monto.integer' => 'El monto debe ser un número entero.',
            'monto.min' => 'El monto debe ser mayor a cero.',
            'monto.unique' => 'Ya existe un monto del mismo valor.',

            'color.required' => 'El campo color es obligatorio.',
            'color.string' => 'El color debe ser una cadena de texto.',
            'color.unique' => 'Ya existe un color registrado ',

            'tipo.required' => 'El campo tipo es obligatorio.',
            'tipo.in' => 'El tipo debe ser ingreso o retiro.',
            'monto.max' => 'El monto no debe superar el tope configurado.'

            
         
        ];
    }
    public function withValidator(Validator $validator)
    {
        if(!$this->input('id')){
        
        $validator->after(function ($validator) {
            $color = $this->input('color');
            $tipo = $this->input('tipo');
            $ingresoRetiro = $this->boolean('ingreso_retiro');
            $opuesto= $this->input('opuesto');

            if ($ingresoRetiro && $opuesto==='registrar_opuesto') {

                $tipoDefinido= $tipo === 'ingreso' ? 'Retirar':'Agregar';
                $existeEnOtroTipo = DB::table('monedas_predefinidas')
                    ->where('color', $color)
                    ->where('tipo', '!=', $tipo) 
                    ->where('estado', 'activo')
                    ->exists();

                if ($existeEnOtroTipo) {
                    $validator->errors()->add('color', 'El color ya está registrado en el tipo '.$tipoDefinido);
                    $validator->errors()->add('deshabilitar', 'si');

                }
            }
        });
        }
    }

}
