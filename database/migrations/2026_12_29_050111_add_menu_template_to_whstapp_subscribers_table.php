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
        Schema::table('whstapp_subscribers', function (Blueprint $table) {
            $table->text('menu_welcome_message')->nullable()->after('status');
            $table->text('menu_ending_message')->nullable()->after('menu_welcome_message');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whstapp_subscribers', function (Blueprint $table) {
            $table->dropColumn(['menu_welcome_message', 'menu_ending_message']);
        });
    }
};
