<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whstapp_subscribers', function (Blueprint $table) {
            $table->boolean('menu_fallback_enabled')->default(true)->after('menu_ending_message');
        });
    }

    public function down(): void
    {
        Schema::table('whstapp_subscribers', function (Blueprint $table) {
            $table->dropColumn('menu_fallback_enabled');
        });
    }
};
