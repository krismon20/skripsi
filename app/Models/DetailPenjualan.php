<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPenjualan extends Model
{
    // Beri tahu nama tabel aslinya
    protected $table = 'detail_penjualan';

    // Beri tahu primary key-nya
    protected $primaryKey = 'id_detail';

    // Matikan timestamps karena tidak ada kolom created_at/updated_at
    public $timestamps = false;

    protected $guarded = [];
}