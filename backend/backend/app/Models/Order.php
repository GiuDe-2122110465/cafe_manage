<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    // Phải thêm các cột mới vào đây để Laravel cho phép lưu dữ liệu
    protected $fillable = [
        'user_id', 
        'table_id', 
        'total_amount', 
        'status', 
        'payment_method', 
        'payment_status', 
        'note'
    ];

    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function productRatings() {
    return $this->hasMany(ProductRating::class);
}

public function staffRating() {
    return $this->hasOne(StaffRating::class);
}
}