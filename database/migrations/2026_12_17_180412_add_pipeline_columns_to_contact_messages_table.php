<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the lead pipeline fields: private notes, a follow-up date and when the enquiry was replied to.
     */
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('status');
            $table->date('follow_up_on')->nullable()->after('notes');
            $table->timestamp('replied_at')->nullable()->after('follow_up_on');

            $table->index('follow_up_on');
        });
    }

    /**
     * Remove the lead pipeline fields.
     */
    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropIndex(['follow_up_on']);
            $table->dropColumn(['notes', 'follow_up_on', 'replied_at']);
        });
    }
};
