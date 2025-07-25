<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    public function filtrarPaginadoConQuery($request, $query)
    {
        $filters = $this->obtenerExceptParam($request);
        $query = $this->aplicarFiltros($query, $filters, $request->query("global"));

        $paginacion = $request->query("nro_paginacion");
        $pagina = $request->query("pagina");
        $sortColmn = $request->query("sortColumn");
        $ascending = $request->query("ascending");
        $esDescarga = $request->query("esDescarga");

        $listaExcel = [];
        if ($sortColmn != '') {
            if ($ascending == "false") {
                $resultados = $query->orderBy($sortColmn, 'desc')->paginate($paginacion, ['*'], 'page', $pagina);
            } else {
                $resultados = $query->orderBy($sortColmn)->paginate($paginacion, ['*'], 'page', $pagina);
            }
        } else {
            $resultados = $query->paginate($paginacion, ['*'], 'page', $pagina);
        }
        if ($esDescarga) {
            // $listaExcel= $query->get()->toArray();
            $listaExcel =  $resultados->getCollection()->toArray();
        }
        return $resultados;
    }
    public function filtrarPaginado($request, $repository)
    {
        $filters = $this->obtenerExceptParam($request);
        $query = $repository->obtenerQuery();
        $query = $this->aplicarFiltros($query, $filters, $request->query("global"));

        $paginacion = $request->query("nro_paginacion");
        $pagina = $request->query("pagina");
        $sortColmn = $request->query("sortColumn");
        $ascending = $request->query("ascending");
        $esDescarga = $request->query("esDescarga");

        $listaExcel = [];
        if ($sortColmn != '') {
            if ($ascending == "false") {
                $resultados = $query->orderBy($sortColmn, 'desc')->paginate($paginacion, ['*'], 'page', $pagina);
            } else {
                $resultados = $query->orderBy($sortColmn)->paginate($paginacion, ['*'], 'page', $pagina);
            }
        } else {
            $resultados = $query->paginate($paginacion, ['*'], 'page', $pagina);
        }
        if ($esDescarga) {
            // $listaExcel= $query->get()->toArray();
            $listaExcel =  $resultados->getCollection()->toArray();
        }
        return $resultados;
    }
    public function filtrarPaginadoQuery($request, $query)
    {
        $filters = $this->obtenerExceptParam($request);
        $query = $this->aplicarFiltros($query, $filters, $request->query("global"));

        $paginacion = $request->query("nro_paginacion");
        $pagina = $request->query("pagina");
        $sortColmn = $request->query("sortColumn");
        $ascending = $request->query("ascending");
        $esDescarga = $request->query("esDescarga");

        $listaExcel = [];
        if ($sortColmn != '') {
            if ($ascending == "false") {
                $resultados = $query->orderBy($sortColmn, 'desc')->paginate($paginacion, ['*'], 'page', $pagina);
            } else {
                $resultados = $query->orderBy($sortColmn)->paginate($paginacion, ['*'], 'page', $pagina);
            }
        } else {
            $resultados = $query->paginate($paginacion, ['*'], 'page', $pagina);
        }
        if ($esDescarga) {
            // $listaExcel= $query->get()->toArray();
            $listaExcel =  $resultados->getCollection()->toArray();
        }
        return $resultados;
    }
    public function obtenerExceptParam($request)
    {
        return $request->except(['page', 'nro_paginacion', 'sortColumn', 'ascending', 'esDescarga', 'global']);
    }
    public function aplicarFiltroColumna($query, $column, $value)
    {
        $primerCaracter = mb_substr($value, 0, 1);
        $segundoCaracter = mb_substr($value, 1, 1);

        $operador = $this->es_operador($primerCaracter, $segundoCaracter);
        if (!is_null($operador)) {
            $long = strlen(trim($operador));
            $query->where($column, $operador, substr($value, $long));
        } else {
            $query->where($column, 'like', '%' . $value . '%');
        }
    }
    public function es_operador($caracter, $caracter2)
    {

        if ($caracter == '=') {
            return $caracter;
        } else {
            $caract = $caracter . $caracter2;
            if ($caract == '>=' || $caract == '<=') {
                return $caract;
            } else {
                if ($caracter == '<' || $caracter == '>') {
                    return $caracter;
                }
            }
            return null;
        }
        return null;
    }

    public function aplicarFiltros($query, array $filters, $filtro_global = null)
    {
        // Aplicar filtro global si no es nulo

        if (!is_null($filtro_global)) {
            $query->where(function ($globalQuery) use ($filters, $filtro_global) {
                foreach ($filters as $column => $value) {
                    if (str_contains($column, ':')) {
                        // Buscar en relaciones
                        $this->aplicarFiltroRelacionGlobal($globalQuery, $column, $filtro_global);
                    } elseif ($this->esCampoCalculado($column)) {
                        $globalQuery->orHaving($column, 'like', '%' . $filtro_global . '%');
                    } else {
                        // Buscar en columnas directas
                        $globalQuery->orWhere($column, 'like', '%' . $filtro_global . '%');
                    }
                }
            });
        }

        // Aplicar los filtros específicos
        foreach ($filters as $column => $value) {
            if ($value) {
                if (str_contains($column, ':')) {
                    $this->aplicarFiltroRelacion($query, $column, $value);
                } elseif ($this->esCampoCalculado($column)) {
                    $query->having($column, 'like', '%' . $value . '%');
                } else {
                    $this->aplicarFiltroColumna($query, $column, $value);
                }
            }
        }

        return $query;
    }
    private function esCampoCalculado($column)
    {
        //campos para filiacion dos
        $camposCalculados = ['total_reses', 'total_reses_caidas', 'filiacion_ingresos_ids', 'orden_compras_ids', 'unidad_negocios', 'proveedores', 'created_at_formatted'];
        return in_array($column, $camposCalculados);
    }

    public function aplicarFiltroRelacion($query, $column, $value)
    {
        $relationParts = explode(':', $column);
        $relation = array_shift($relationParts);
        $relationColumn = implode(':', $relationParts);

        $query->whereHas($relation, function ($subQuery) use ($relationColumn, $value) {
            if (str_contains($relationColumn, ':')) {
                $this->aplicarFiltroRelacion($subQuery, $relationColumn, $value);
            } else {
                $this->aplicarFiltroColumna($subQuery, $relationColumn, $value);
            }
        });
    }

    public function aplicarFiltroRelacionGlobal($query, $column, $filtro_global)
    {
        $relationParts = explode(':', $column);
        $relation = array_shift($relationParts);
        $relationColumn = implode(':', $relationParts);

        $query->orWhereHas($relation, function ($subQuery) use ($relationColumn, $filtro_global) {
            if (str_contains($relationColumn, ':')) {
                $this->aplicarFiltroRelacionGlobal($subQuery, $relationColumn, $filtro_global);
            } else {
                $subQuery->where($relationColumn, 'like', '%' . $filtro_global . '%');
            }
        });
    }
}
