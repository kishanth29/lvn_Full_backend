<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReviewsTable extends Migration
{
    public function up()
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained('service_requests')->cascadeOnDelete();
            $table->integer('rating')->nullable();
            $table->text('comment')->nullable();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete(); // role=customer
            $table->foreignId('worker_id')->constrained('users')->cascadeOnDelete(); // role=worker
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('reviews');
    }
}
