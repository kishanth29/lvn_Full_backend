<?php
namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'role',
        'env',
        'google_id',
        'apple_id'
    ];

    protected $hidden = ['password', 'remember_token'];

    // Relationships
    public function serviceRequests()
    {
        return $this->hasMany(ServiceRequest::class, 'customer_id');
    }
    public function tasksAssignedBy()
    {
        return $this->hasMany(Task::class, 'assigned_by');
    }
    public function taskAssignments()
    {
        return $this->hasMany(TaskAssignment::class, 'worker_id');
    }
    public function reviewsAsCustomer()
    {
        return $this->hasMany(Review::class, 'customer_id');
    }
    public function reviewsAsWorker()
    {
        return $this->hasMany(Review::class, 'worker_id');
    }
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}
