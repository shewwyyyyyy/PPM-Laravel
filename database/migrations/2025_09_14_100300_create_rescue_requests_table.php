<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rescue_requests', function (Blueprint $table) {
            $table->id();
            $table->string('rescue_code')->unique();
            $table->foreignId('assigned_rescuer')->nullable()->constrained('users');
            $table->foreignId('user_id')->constrained('users');
            $table->string('status')->default('pending');
            $table->foreignId('building_id')->nullable()->constrained('buildings');
            $table->foreignId('floor_id')->nullable()->constrained('floors');
            $table->foreignId('room_id')->nullable()->constrained('rooms');
            $table->text('description')->nullable();
            $table->string('mobility_status')->nullable();
            $table->text('injuries')->nullable();
            $table->string('urgency_level')->nullable();
            $table->text('additional_info')->nullable();
            $table->string('firstName')->nullable();
            $table->string('lastName')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rescue_requests');
    }
};
