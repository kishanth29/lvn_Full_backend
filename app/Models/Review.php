<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\ServiceRequest;
use App\Models\User;

class Review extends Model
{
    protected $fillable = [
        'service_request_id',
        'rating',
        'comment',
        'customer_id',
        'worker_id'
    ];

    public function serviceRequest()
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function worker()
    {
        return $this->belongsTo(User::class, 'worker_id');
    }
}
