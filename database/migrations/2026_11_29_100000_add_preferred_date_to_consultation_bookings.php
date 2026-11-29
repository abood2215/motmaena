<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The visit day a customer picked when asking for an appointment with Dr. Tariq (null = any day / open booking).
    public function up(): void
    {
        Schema::table('consultation_bookings', function (Blueprint $table) {
            $table->date('preferred_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('consultation_bookings', fn (Blueprint $table) => $table->dropColumn('preferred_date'));
    }
};
