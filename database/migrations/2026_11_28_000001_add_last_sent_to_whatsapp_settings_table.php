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
        Schema::table('whatsapp_notification_settings', function (Blueprint $table) {
            $table->date('last_sent_date')->nullable()->after('scheduled_time');
            $table->timestamp('last_sent_at')->nullable()->after('last_sent_date');
            $table->string('last_sent_status', 50)->nullable()->after('last_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_notification_settings', function (Blueprint $table) {
            $table->dropColumn(['last_sent_date', 'last_sent_at', 'last_sent_status']);
        });
    }
};
