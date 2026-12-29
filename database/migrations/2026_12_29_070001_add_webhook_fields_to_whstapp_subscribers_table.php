<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whstapp_subscribers', function (Blueprint $table) {
            $table->string('webhook_url')->nullable()->after('menu_ending_message');
            $table->string('webhook_secret', 64)->nullable()->after('webhook_url');
        });
    }

    public function down(): void
    {
        Schema::table('whstapp_subscribers', function (Blueprint $table) {
            $table->dropColumn(['webhook_url', 'webhook_secret']);
        });
    }
};
