<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('designation', 100)->nullable()->after('name');
            $table->timestamp('activated_at')->nullable()->after('password_changed_at');
        });

        // Which branches a user belongs to (recorded only; not used to restrict access yet).
        Schema::create('branch_user', function (Blueprint $table) {
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['branch_id', 'user_id']);
        });

        // Activation links sent by WhatsApp. Only a SHA-256 of the link token is stored.
        Schema::create('user_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->unsignedSmallInteger('valid_hours');
            $table->text('note')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedSmallInteger('send_count')->default(0);
            $table->string('last_error', 500)->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_invitations');
        Schema::dropIfExists('branch_user');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['designation', 'activated_at']);
        });
    }
};
