<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Give products and services a display order the admin can change, starting from their current id order.
     */
    public function up(): void
    {
        foreach (['products', 'services'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->integer('order')->default(0)->after('active');
            });

            foreach (DB::table($tableName)->orderBy('id')->pluck('id') as $position => $id) {
                DB::table($tableName)->where('id', $id)->update(['order' => $position + 1]);
            }
        }
    }

    /**
     * Remove the display order columns.
     */
    public function down(): void
    {
        foreach (['products', 'services'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('order');
            });
        }
    }
};
