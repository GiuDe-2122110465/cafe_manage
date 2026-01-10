<?php 
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductRating extends Model
{
    protected $fillable = ['order_id', 'product_id', 'rating', 'comment'];

    public function product() {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function order() {
        return $this->belongsTo(Order::class, 'order_id');
    }
}