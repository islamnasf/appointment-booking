<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 0 = Sunday ... 6 = Saturday
            $table->string('start_time', 5);        // "09:00"
            $table->string('end_time', 5);          // "17:00"
            $table->timestamps();

            $table->unique(['service_id', 'weekday', 'start_time', 'end_time'], 'availability_window_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('availabilities');
    }
};
