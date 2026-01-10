<?php 
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffRating extends Model
{
    protected $fillable = ['order_id', 'table_id', 'rating', 'comment'];

    // Để lấy tên bàn (ví dụ: Bàn số 5)
    public function table() {
        return $this->belongsTo(Table::class, 'table_id');
    }

    // Để lấy tên khách hàng và mã đơn hàng
    public function order() {
        return $this->belongsTo(Order::class, 'order_id');
    }
}