<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_assignment_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('campus_id')->nullable()->index();
            $table->unsignedBigInteger('student_id')->index();
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('bed_id')->nullable();
            $table->unsignedBigInteger('hostel_id')->nullable();
            $table->string('room_label')->nullable();
            $table->string('hostel_name')->nullable();
            $table->string('bed_label')->nullable();
            $table->unsignedInteger('semester')->nullable();
            $table->string('action', 20); // assigned | unassigned
            $table->string('performed_by')->nullable();
            $table->string('batch')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_assignment_histories');
    }
};
