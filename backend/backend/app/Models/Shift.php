<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use HasFactory;

    // Cho phép nạp dữ liệu vào các cột này
    protected $fillable = [
        'name',
        'start_time',
        'end_time',
    ];

    /**
     * Một ca (Shift) có thể xuất hiện trong nhiều lịch trình (WorkSchedules)
     */
    public function workSchedules()
    {
        return $this->hasMany(WorkSchedule::class);
    }
}