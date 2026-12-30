<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KsbRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'nama' => 'required|string|max:255',
            'jabatan' => 'required|string|max:100',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'motto' => 'required|string|max:255', // batas kolom, termasuk tag HTML dari editor
            'instagram' => 'nullable|string|max:255',
            'facebook' => 'nullable|string|max:255',
            'whatsapp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+ \-]+$/'],
        ];
    }

    public function messages()
    {
        return ['whatsapp.regex' => 'Nomor WhatsApp hanya boleh berisi angka (boleh memakai "+", spasi, atau "-").'];
    }
}
