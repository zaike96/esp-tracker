<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('device_data', function (Blueprint $table) {
            $table->id();
            $table->string('device_id');
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->decimal('speed', 8, 2)->nullable();
            $table->boolean('equipped')->default(false);
            $table->boolean('crash')->default(false);
            $table->decimal('ax', 8, 3)->nullable();
            $table->decimal('ay', 8, 3)->nullable();
            $table->decimal('az', 8, 3)->nullable();
            $table->decimal('gx', 8, 3)->nullable();
            $table->decimal('gy', 8, 3)->nullable();
            $table->decimal('gz', 8, 3)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_data');
    }
};