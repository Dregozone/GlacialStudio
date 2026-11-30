<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Service copy and "What's included" lists, keyed by service name. Prices are left as they are.
     *
     * @var array<string, array{description: string, features: string}>
     */
    private const PACKAGES = [
        'Web Application Development' => [
            'description' => 'Work directly with the developer to plan, build and launch your web application, with no hand-offs along the way.',
            'features' => 'Discovery call and written plan|Custom, mobile-friendly design|Built with Laravel and modern tools|Regular previews while it is built|Launch and deployment|30-day bug-fix warranty',
        ],
        'Consulting' => [
            'description' => 'Get your new project idea off the ground, or improve an existing product, with practical advice from an experienced developer.',
            'features' => 'Review of your idea or existing product|Technical advice and planning|Code and architecture review|Clear written recommendations|Follow-up call to answer questions',
        ],
    ];

    /**
     * @var array<string, array{description: string, features: string}>
     */
    private const ORIGINAL = [
        'Web Application Development' => [
            'description' => 'Work directly with the developer to plan, build and launch your web application, with no hand-offs along the way.',
            'features' => '',
        ],
        'Consulting' => [
            'description' => 'Consult with Glacial Studio to get your new project idea off the ground or to improve an existing product.',
            'features' => '',
        ],
    ];

    public function up(): void
    {
        foreach (self::PACKAGES as $name => $copy) {
            DB::table('services')->where('name', $name)->update($copy);
        }
    }

    public function down(): void
    {
        foreach (self::ORIGINAL as $name => $copy) {
            DB::table('services')->where('name', $name)->update($copy);
        }
    }
};
