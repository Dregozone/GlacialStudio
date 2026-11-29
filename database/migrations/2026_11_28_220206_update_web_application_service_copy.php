<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rewrite the Web Application Development description in the studio's solo voice.
     */
    public function up(): void
    {
        DB::table('services')
            ->where('name', 'Web Application Development')
            ->update(['description' => 'Work directly with the developer to plan, build and launch your web application, with no hand-offs along the way.']);
    }

    /**
     * Restore the original description.
     */
    public function down(): void
    {
        DB::table('services')
            ->where('name', 'Web Application Development')
            ->update(['description' => 'Speak with our team of experts to get your web application developed.']);
    }
};
