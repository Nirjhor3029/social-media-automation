<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('whstapp_subscribers', function (Blueprint $table) {
            $table->string('api_key', 64)->nullable()->unique()->after('session');
        });

        DB::table('whstapp_subscribers')->whereNull('api_key')->orderBy('id')->each(function ($subscriber) {
            DB::table('whstapp_subscribers')->where('id', $subscriber->id)->update([
                'api_key' => Str::random(48),
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whstapp_subscribers', function (Blueprint $table) {
            $table->dropColumn('api_key');
        });
    }
};
