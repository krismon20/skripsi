<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiPenjualan extends Model
{
    // Beri tahu Laravel nama tabel aslinya
    protected $table = 'transaksi_penjualan'; //

    // Beri tahu Laravel primary key-nya bukan 'id', melainkan 'id_transaksi'
    protected $primaryKey = 'id_transaksi'; //

    // Karena id_transaksi berupa huruf (seperti 'TRX00001'), matikan auto-increment
    public $incrementing = false; //
    protected $keyType = 'string';

    // Matikan fitur timestamps karena tidak ada kolom created_at & updated_at di tabel
    public $timestamps = false; //[cite: 1]

    // Izinkan semua kolom diisi secara massal
    protected $guarded = [];
}