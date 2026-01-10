<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    // Phải khớp với các field bạn gửi từ Vue FormData
    protected $fillable = [
        'category_id', 
        'name', 
        'price', 
        'description', 
        'image', 
        'is_available'
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}