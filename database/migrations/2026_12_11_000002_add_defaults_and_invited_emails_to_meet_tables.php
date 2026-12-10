<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zoom_accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('zoom_accounts', 'default_meeting_id')) {
                $table->string('default_meeting_id')->nullable()->after('zoom_user_id');
            }
            if (!Schema::hasColumn('zoom_accounts', 'default_join_url')) {
                $table->text('default_join_url')->nullable()->after('default_meeting_id');
            }
            if (!Schema::hasColumn('zoom_accounts', 'default_passcode')) {
                $table->string('default_passcode')->nullable()->after('default_join_url');
            }
        });

        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'invited_emails')) {
                $table->json('invited_emails')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'invited_emails')) {
                $table->dropColumn('invited_emails');
            }
        });

        Schema::table('zoom_accounts', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('zoom_accounts', 'default_meeting_id') ? 'default_meeting_id' : null,
                Schema::hasColumn('zoom_accounts', 'default_join_url') ? 'default_join_url' : null,
                Schema::hasColumn('zoom_accounts', 'default_passcode') ? 'default_passcode' : null,
            ]);
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
