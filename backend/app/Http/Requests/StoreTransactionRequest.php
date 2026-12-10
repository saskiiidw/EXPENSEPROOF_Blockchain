<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'],
            'category' => ['required', 'string', 'max:80'],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:2000'],
            'reference_transaction_code' => ['nullable', 'string', 'exists:transactions,transaction_code'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama transaksi',
            'type' => 'jenis transaksi',
            'amount' => 'nominal',
            'category' => 'kategori',
            'transaction_date' => 'tanggal transaksi',
            'description' => 'deskripsi',
            'reference_transaction_code' => 'ID transaksi referensi',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'string' => 'Kolom :attribute harus berupa teks.',
            'numeric' => 'Kolom :attribute harus berupa angka yang valid.',
            'max' => 'Kolom :attribute melebihi batas panjang maksimum.',
            'in' => 'Pilihan :attribute tidak valid.',
            'date_format' => 'Format :attribute harus YYYY-MM-DD.',
            'amount.min' => 'Nominal transaksi harus lebih besar dari nol.',
            'reference_transaction_code.exists' => 'ID transaksi asli yang dijadikan referensi tidak ditemukan.',
        ];
    }
}
