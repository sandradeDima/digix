import { filter } from "lodash";
import Constantes from "./Constantes";
export default {
    validarEnteroRequerido(val, ctx, fields) {
        if (val.trim()=="") {
            ctx.addIssue({
                message: Constantes.MENSAJE_VALIDACION.REQUERIDO,
                path: fields
            });
        }
        const parsed = parseInt(val);
        if (!isNaN(parsed) || val.trim()=="" || parsed <= 0) {
            if (!isNaN(parsed) || val.trim()=="" || parsed <= 0){
            ctx.addIssue({
                message: Constantes.MENSAJE_VALIDACION.REQUERIDO,
                path: fields
            });
        }
        }
    },
    mensajeError(mensaje, ctx, fields) {
            ctx.addIssue({
                message: mensaje,
                path: fields
            });
    },
    validarFormato(val, format, ctx, fields) {
        if (!format.test(val)) {
            ctx.addIssue({
                message: Constantes.MENSAJE_VALIDACION.FORMATO_INVALIDO,
                path: fields
            });
            return false
        }
        return true
    },
    validarIdRequerido(val, ctx, z) {
        const parsed = parseInt(val);
        if (isNaN(parsed) || parsed <= 0) {
            ctx.addIssue({
                code: z.ZodIssueCode.custom,
                message: Constantes.MENSAJE_VALIDACION.REQUERIDO,
            });
            return z.NEVER;
        }
        return parsed;
    },
    /**
     * Sirve para agrupar un array por alguna columna
     * @param array
     * @param key
     * @returns {*}
     */
    groupBy(array, key) {
        return array.reduce((result, currentValue) => {
            const groupKey = currentValue[key];
            if (!result[groupKey]) {
                result[groupKey] = [];
            }
            result[groupKey].push(currentValue);
            return result;
        }, {});
    },
    /**
     * Sirve para filtrar un array por alguna columna
     * @param array
     * @param key
     * @param value
     * @returns {*}
     */
    filtrarArray(array, key, value) {
        return array.filter((elemento) => {
            if (!value) {
                return true;
            } else if (typeof value === 'number') {
                return elemento[key] === value;
            } else if (typeof value === 'string') {
                return elemento[key].toLowerCase().includes(value.toLowerCase());
            }
            return false;
        });
    },

    onError(errors) {
        let resp = 'Ha ocurrido un error<br>';
        if (errors) {
            Object.entries(errors).forEach(([key, value]) => {
                resp = resp + value + '<br>';
            });
        }
        return resp;
    },

    /**
     *
     * @param {String} query - El valor a buscar el values
     * @param {Object} values - Valores donde buscar
     * @param [String] filterKey - Array de las propiedades para buscar en values
     * @returns boolean
     */
    filterValueInclude(query, values, filterKey) {
        query = query.toString().toLowerCase();
        
        function obtenerPropiedad(objeto, referencia) {
            const partes = referencia.split('.');
            return partes.reduce((acumulador, parte) => acumulador ? acumulador[parte] : undefined, objeto);
        }
        const filtered = Object.assign({}, ...filterKey.map(key => {
            return { [key]: obtenerPropiedad(values, key) };
        }));
        values = Object.values(filtered);
        query = query.trim().toLowerCase();
        const salida = values.some(val => {
            if (val) {
                return val.toString().toLowerCase().includes(query);
            }
            return false;
        });
    
        return salida;
    }
}
