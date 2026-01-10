<?php
// app/Models/WorkSchedule.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'shift_id',
        'work_date',
        'status'
    ];

    // Thiết lập quan hệ để sau này hiển thị tên ca và tên nhân viên
    public function shift() {
        return $this->belongsTo(Shift::class);
    }

    public function user() {
        return $this->belongsTo(User::class);
    }
}