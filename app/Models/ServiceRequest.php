<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Task;
use App\Models\Review;

class ServiceRequest extends Model
{
    protected $fillable = [
        'description',
        'media_url',
        'preferred_date',
        'customer_id',
        'work_type',
        'status'
    ];

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
}
