<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    // Cực kỳ quan trọng để hàm Category::create hoạt động
    protected $fillable = ['name', 'slug']; 
}