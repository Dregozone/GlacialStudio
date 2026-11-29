<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Add the columns behind the product detail pages and backfill slugs and audiences.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('name');
            $table->string('audience')->default('consumer')->after('slug');
            $table->string('tagline')->nullable()->after('description');
            $table->text('long_description')->nullable()->after('tagline');
            $table->json('highlights')->nullable();
            $table->json('faq')->nullable();
            $table->json('screenshots')->nullable();
            $table->string('cta_label')->nullable();
            $table->boolean('demo_request')->default(false);
        });

        foreach (DB::table('products')->orderBy('id')->get(['id', 'name']) as $product) {
            $isScribe = $product->name === 'Scribe MES';

            DB::table('products')->where('id', $product->id)->update([
                'slug' => $this->uniqueSlug($product->name, $product->id),
                'audience' => $isScribe ? 'business' : 'consumer',
                'demo_request' => $isScribe,
            ]);
        }

        Schema::table('products', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    /**
     * Remove the detail page columns.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['slug']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'slug', 'audience', 'tagline', 'long_description', 'highlights', 'faq', 'screenshots', 'cta_label', 'demo_request',
            ]);
        });
    }

    private function uniqueSlug(string $name, int $id): string
    {
        $slug = Str::slug($name);

        return DB::table('products')->where('slug', $slug)->where('id', '!=', $id)->exists()
            ? "{$slug}-{$id}"
            : $slug;
    }
};
