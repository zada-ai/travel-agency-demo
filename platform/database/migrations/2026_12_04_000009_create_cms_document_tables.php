<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Documents (polymorphic, private disk) + CMS (pages/menus/banners) + polymorphic SEO.
 * Laravel's `notifications` table is published separately via `php artisan notifications:table`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->morphs('documentable'); // documentable_type + documentable_id (+index)
            $table->string('category')->index(); // passport|cnic|photo|visa|vaccine|payment_proof|voucher|ticket|other
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime', 128)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('uploaded')->index(); // uploaded|verified|rejected
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->string('title');
            $table->string('slug')->index();
            $table->longText('body')->nullable();
            $table->json('seo')->nullable();
            $table->string('status')->default('draft')->index(); // draft|published
            $table->timestamps();
            $table->unique(['agency_id', 'slug']);
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->string('name');
            $table->string('location')->index(); // header|footer
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->nullOnDelete();
            $table->string('label');
            $table->string('url');
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('agency_id')->default(1)->index();
            $table->string('title')->nullable();
            $table->string('image');
            $table->string('link')->nullable();
            $table->string('position')->default('home_hero')->index();
            $table->boolean('active')->default(true)->index();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('seo_meta', function (Blueprint $table) {
            $table->id();
            $table->morphs('metaable');
            $table->string('title')->nullable();
            $table->string('description', 512)->nullable();
            $table->string('keywords')->nullable();
            $table->json('og')->nullable();
            $table->json('schema')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_meta');
        Schema::dropIfExists('banners');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menus');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('documents');
    }
};
