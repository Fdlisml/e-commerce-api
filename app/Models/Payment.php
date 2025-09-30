<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    /**
     * Model ini bersifat opsional untuk kasus sederhana,
     * tapi sangat berguna jika Anda ingin menyimpan histori pembayaran yang lebih detail
     * atau jika satu order bisa memiliki beberapa percobaan pembayaran.
     */

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'order_id',
        'status', // success, pending, failure
        'payment_type', // gopay, bank_transfer, etc.
        'raw_response', // Untuk menyimpan response lengkap dari payment gateway (berguna untuk debug)
    ];

    /**
     * The attributes that should be cast.
     * 'raw_response' akan di-cast sebagai JSON, sehingga bisa diakses sebagai array/object.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'raw_response' => 'json',
    ];

    /**
     * Relasi: Sebuah Payment dimiliki oleh satu Order.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
