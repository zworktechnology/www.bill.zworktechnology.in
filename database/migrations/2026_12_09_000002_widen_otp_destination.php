<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** OTP codes can now be emailed, so the destination must hold an email address. */
    public function up(): void
    {
        Schema::table('otp_codes', function (Blueprint $table) {
            $table->string('destination', 255)->change();
        });
    }

    public function down(): void
    {
        Schema::table('otp_codes', function (Blueprint $table) {
            $table->string('destination', 20)->change();
        });
    }
};
