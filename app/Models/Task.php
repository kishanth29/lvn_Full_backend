<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\TaskAssignment;

class Task extends Model
{
    protected $fillable = [
        'service_request_id',
        'start_time',
        'end_time',
        'notes',
        'assigned_by',
        'status'
    ];

    public function serviceRequest()
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function assignments()
    {
        return $this->hasMany(TaskAssignment::class);
    }
}
