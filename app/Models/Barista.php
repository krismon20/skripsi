<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barista extends Model
{
    protected $table = 'barista';
    protected $primaryKey = 'id_barista';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['id_barista', 'nama_barista'];
}
