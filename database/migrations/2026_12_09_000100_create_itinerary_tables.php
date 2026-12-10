<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
        });

        // Islands / towns where guests stay overnight.
        Schema::create('places', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('short_name')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('hotels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('place_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category')->default('uncategorised'); // standard | deluxe | superior | uncategorised
            $table->json('room_types')->nullable();
            $table->string('note')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // A reusable day of the tour (e.g. "Port Blair -> Havelock, Radhanagar Beach").
        Schema::create('day_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');                 // admin label
            $table->string('route');                // heading shown on the day card
            $table->string('short');                // main sights, one line
            $table->string('start')->nullable();    // start time label
            $table->boolean('early_start')->default(false);
            $table->json('timeline');               // [{t, a}]
            $table->text('tip')->nullable();
            $table->foreignId('stay_place_id')->nullable()->constrained('places')->nullOnDelete();
            $table->json('ferries')->nullable();    // [{from, to}] place names, ferry legs on this day
            $table->json('inclusions')->nullable(); // extra "Included" lines this day adds
            $table->string('photo')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Named shortcuts: nights per place + default add-ons, optional fixed day list.
        Schema::create('route_presets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('title')->nullable();    // trip title on the cover
            $table->json('stays');                  // [{place_id, nights}] in travel order
            $table->json('addons')->nullable();     // ['ross_northbay', 'baratang', 'elephant']
            $table->json('day_codes')->nullable();  // optional fixed list of day block codes
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Inclusions, exclusions, pay-on-the-spot items, FAQs.
        Schema::create('content_items', function (Blueprint $table) {
            $table->id();
            $table->string('type');                 // included | excluded | pay_locally | faq
            $table->text('text');
            $table->text('detail')->nullable();     // FAQ answer / pay-locally note
            $table->string('condition')->default('always'); // always | cp | map | ap | not_ap
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('quote_no')->unique();
            $table->string('status')->default('draft'); // draft | sent | confirmed | cancelled
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('client_name');
            $table->string('client_phone')->nullable();
            $table->unsignedSmallInteger('adults')->default(2);
            $table->unsignedSmallInteger('children')->default(0);
            $table->string('children_ages')->nullable();
            $table->unsignedSmallInteger('infants')->default(0);

            $table->date('arrival_date');
            $table->foreignId('route_preset_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title')->nullable();
            $table->string('package_type')->nullable();
            $table->json('stays');
            $table->json('addons')->nullable();
            $table->string('category')->default('deluxe');
            $table->string('meal_plan')->default('cp'); // cp | map | ap
            $table->string('room_note')->nullable();
            $table->json('hotels')->nullable();          // [{place_id, hotel_ids[], room}]
            $table->json('days')->nullable();            // [{code, note}]
            $table->string('vehicle')->nullable();

            $table->string('price_basis')->default('per_person'); // per_person | per_couple | total
            $table->unsignedInteger('amount')->default(0);
            $table->unsignedInteger('child_amount')->nullable();
            $table->unsignedSmallInteger('min_pax')->nullable();
            $table->string('gst_mode')->default('extra'); // extra | included
            $table->decimal('gst_pct', 5, 2)->default(5);
            $table->unsignedInteger('paid')->default(0);
            $table->string('option_b_meal_plan')->nullable();
            $table->unsignedInteger('option_b_amount')->nullable();

            $table->unsignedSmallInteger('valid_days')->default(7);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('content_items');
        Schema::dropIfExists('route_presets');
        Schema::dropIfExists('day_blocks');
        Schema::dropIfExists('hotels');
        Schema::dropIfExists('places');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_admin'));
    }
};
