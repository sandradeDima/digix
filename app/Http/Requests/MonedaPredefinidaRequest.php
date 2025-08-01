<?php

namespace App\Http\Requests;

use App\Models\Configuraciones;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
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


            $config = Configuraciones::active()->first();
            $montoTope = $config?->monto_ficha_tope;


             $id = $this->input('id');


        $montoRule = Rule::unique('monedas_predefinidas', 'monto')
              ->where(function ($query) {
               return $query->where('tipo', $this->tipo)
                         ->where('estado', 'activo');
           });

                 if ($id) {
                       $montoRule->ignore($id);
                 }

    $montoRules = [
        'required',
        'integer',
        'min:1',
        $montoRule,
    ];

    if ($montoTope !== null) {
        $montoRules[] = 'max:' . $montoTope;
    }

  
    $colorRule = Rule::unique('monedas_predefinidas', 'color')
        ->where(function ($query) {
            return $query->where('tipo', $this->tipo)
                         ->where('estado', 'activo');
        });

    if ($id) {
        $colorRule->ignore($id);
    }

    return [
        'monto' => $montoRules,
        'tipo' => ['required', 'in:ingreso,retiro'],
        'color' => [
            'required',
            'string',
            $colorRule,
        ],
    ];



        /*
    $config = Configuraciones::active()->first();
    $montoTope = $config?->monto_ficha_tope;

  $id = $this->route('moneda_predefinida');

    if ($id) {
        $montoRule->ignore($id);
    }

    $montoRules = [
        'required',
        'integer',
        'min:1',
        Rule::unique('monedas_predefinidas')->where(function ($query) {
            return $query->where('tipo', $this->tipo)
                         ->where('estado', 'activo');
        }),
    ];

 
    if ($montoTope !== null) {
        $montoRules[] = 'max:' . $montoTope;
    }
    
        return [
        'monto' =>  $montoRules ,
        'tipo' => ['required', 'in:ingreso,retiro'],
        'color' => [
            'required',
            'string',
            Rule::unique('monedas_predefinidas', 'color')->where(function ($query) {
                   return $query->where('tipo', $this->tipo)
                             ->where('estado', 'activo'); 
            })
               ->ignore($id)
            ,
        ],
    ];

      */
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

}
