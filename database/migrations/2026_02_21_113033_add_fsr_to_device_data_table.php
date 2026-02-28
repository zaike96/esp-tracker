<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    Schema::table('device_data', function (Blueprint $table) {
        $table->integer('fsr')->default(0)->after('device_id'); // store raw FSR value
    });
}

public function down(): void
{
    Schema::table('device_data', function (Blueprint $table) {
        $table->dropColumn('fsr');
    });
}
};
