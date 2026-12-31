<?php

namespace App\Http\Requests\Ujian;

use Illuminate\Foundation\Http\FormRequest;

class SimpanJawabanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'soal_id' => ['required', 'integer', 'exists:soal,id'],
            'opsi_id' => ['nullable', 'integer'],
            'ditandai_ragu' => ['sometimes', 'boolean'],
            'opsi_dicoret' => ['sometimes', 'array'],
            'opsi_dicoret.*' => ['string', 'in:A,B,C,D,E'],
            'durasi_detik' => ['sometimes', 'integer', 'min:0', 'max:14400'],
        ];
    }
}
