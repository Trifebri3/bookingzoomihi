<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('user')->after('email');
            }
            if (!Schema::hasColumn('users', 'unit_name')) {
                $table->string('unit_name')->nullable()->after('role');
            }
        });

        Schema::create('zoom_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('account_email')->unique();
            $table->string('zoom_user_id')->default('me');
            $table->unsignedInteger('max_concurrent')->default(1);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('zoom_hosts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zoom_account_id')->constrained('zoom_accounts')->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('unit_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('zoom_account_id')->nullable()->constrained('zoom_accounts')->nullOnDelete();
            $table->foreignId('zoom_host_id')->nullable()->constrained('zoom_hosts')->nullOnDelete();
            $table->string('agenda');
            $table->date('booking_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('duration_minutes');
            $table->string('unit_name')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_breakout_request')->default(false);
            $table->string('status')->default('confirmed')->index(); // confirmed, pending, cancelled, completed, rejected
            $table->string('zoom_meeting_id')->nullable();
            $table->text('zoom_join_url')->nullable();
            $table->text('zoom_start_url')->nullable();
            $table->string('zoom_passcode')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('booking_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('booking_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('recipient_email');
            $table->string('type'); // confirmation, reminder, update, cancellation, admin_alert
            $table->string('status')->default('sent');
            $table->json('payload')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('booking_notifications');
        Schema::dropIfExists('booking_logs');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('zoom_hosts');
        Schema::dropIfExists('zoom_accounts');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'unit_name']);
        });
    }
};
