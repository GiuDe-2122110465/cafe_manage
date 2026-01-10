<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Table extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'table_number',
        'status',
        'qr_code',
        'last_activity'
    ];

    // THÊM ĐOẠN NÀY VÀO MODEL
    protected $casts = [
        'last_activity' => 'datetime:Y-m-d\TH:i:s\Z', // Ép định dạng chuẩn UTC quốc tế
    ];
}