<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'photo'   => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048', // 2 MB
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'El identificador del usuario es requerido.',
            'user_id.exists'   => 'El usuario no existe.',
            'photo.required'   => 'La foto es requerida.',
            'photo.image'      => 'El archivo debe ser una imagen.',
            'photo.mimes'      => 'La imagen debe ser JPG, PNG o WebP.',
            'photo.max'        => 'La imagen no puede pesar más de 2 MB.',
        ];
    }
}
