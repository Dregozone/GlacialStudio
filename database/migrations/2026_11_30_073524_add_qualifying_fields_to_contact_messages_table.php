<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the optional lead-qualifying fields to contact messages.
     */
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('project_type')->nullable()->after('message');
            $table->string('budget')->nullable()->after('project_type');
            $table->string('timeline')->nullable()->after('budget');
            $table->string('referral_source', 255)->nullable()->after('timeline');
        });
    }

    /**
     * Remove the lead-qualifying fields.
     */
    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropColumn(['project_type', 'budget', 'timeline', 'referral_source']);
        });
    }
};
