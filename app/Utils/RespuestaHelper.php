<?php

namespace App\Utils;

class RespuestaHelper
{
    // Puedes agregar más métodos de respuesta aquí
    public static function message($status = null, $code = null, $message = null, $additionalFields = [])
    {
        $response = [];

        // Agregar solo los campos que no son nulos
        if ($status !== null) {
            $response['status'] = $status;
        }

        $response['code'] = 200;
        if ($code !== null) {
            $response['code'] = $code;
        }

        if ($message !== null) {
            $response['message'] = $message;
        }

        // Agregar campos adicionales si se proporcionan
        if (!empty($additionalFields)) {
            $response = array_merge($response, $additionalFields);
        }

        return response()->json($response, $code);
    }
}
