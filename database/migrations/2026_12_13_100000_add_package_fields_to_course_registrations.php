<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Session packages are sold through the same registrations as courses (course_key "pkg-…").
 * terms_accepted_at: when the customer ticked "I have read the terms, cancellation and privacy policies" before paying.
 * customer_note: what the customer chose on the form (for the package: the area of the sessions).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_registrations', function (Blueprint $table) {
            $table->timestamp('terms_accepted_at')->nullable()->after('paid_at');
            $table->string('customer_note', 255)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('course_registrations', function (Blueprint $table) {
            $table->dropColumn(['terms_accepted_at', 'customer_note']);
        });
    }
};
