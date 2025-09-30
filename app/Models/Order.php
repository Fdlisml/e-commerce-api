<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
        use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'total_price',
        'status', // Contoh: pending, success, failed, expired
        'payment_snap_token', // Untuk menyimpan token dari Midtrans
    ];

    /**
     * Eager load relasi 'details' setiap kali model Order di-query.
     * Ini untuk optimisasi agar tidak terjadi N+1 problem.
     *
     * @var array
     */
    protected $with = ['details'];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'total_price' => 'decimal:2',
    ];

    /**
     * Relasi: Sebuah Order dimiliki oleh satu User.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi: Sebuah Order memiliki banyak item/detail.
     */
    public function details()
    {
        return $this->hasMany(OrderDetail::class);
    }

    /**
     * Relasi: Sebuah Order memiliki satu data Payment.
     */
    public function payment()
    {
        return $this->hasOne(Payment::class);
    }
}
