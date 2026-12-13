<?php

namespace App\Http\Requests;

use App\Models\Transaction;
use App\Services\FinanceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Jumlah dikirim dengan titik ribuan ("1.500.000"); ambil angkanya saja. */
    protected function prepareForValidation(): void
    {
        $this->merge(['amount' => preg_replace('/\D/', '', (string) $this->input('amount'))]);
    }

    public function rules(): array
    {
        return [
            // Tanggal masa lalu boleh (input data historis); masa depan tidak.
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.FinanceService::MIN_DATE, 'before_or_equal:today'],
            'type' => ['required', Rule::in([Transaction::IN, Transaction::OUT])],
            'description' => ['required', 'string', 'max:80'],
            // Pemasukan tidak punya kategori; pengeluaran wajib.
            'category' => ['nullable', 'required_if:type,'.Transaction::OUT, Rule::in(array_keys(Transaction::CATEGORIES))],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'note' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required' => 'Pilih tanggal transaksi.',
            'date.date_format' => 'Format tanggal tidak valid.',
            'date.before_or_equal' => 'Tanggal tidak boleh di masa depan. Pilih hari ini atau tanggal sebelumnya.',
            'date.after_or_equal' => 'Tanggal terlalu lama. Pilih tahun 2000 atau sesudahnya.',
            'type.required' => 'Pilih jenis transaksi.',
            'description.required' => 'Isi keterangan, misalnya “Beli beras 5 kg”.',
            'description.max' => 'Keterangan maksimal 80 karakter.',
            'category.required_if' => 'Pilih salah satu kategori pengeluaran.',
            'category.in' => 'Kategori tidak dikenal.',
            'amount.required' => 'Isi jumlah lebih dari Rp0.',
            'amount.integer' => 'Jumlah harus berupa angka.',
            'amount.min' => 'Isi jumlah lebih dari Rp0.',
            'note.max' => 'Catatan maksimal 200 karakter.',
        ];
    }
}
