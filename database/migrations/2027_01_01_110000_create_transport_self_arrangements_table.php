<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Racers who get to the event on their own and need no seat from the club.
        Schema::create('transport_self_arrangements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sport_event_id')->constrained('sport_events')->cascadeOnDelete();
            $table->foreignId('user_race_profile_id')->constrained('user_race_profiles')->cascadeOnDelete();
            $table->string('direction');
            $table->timestamps();
            $table->unique(['sport_event_id', 'user_race_profile_id'], 'transport_self_event_profile_unique');
        });

        Schema::table('transport_offers', function (Blueprint $table): void {
            // The account offering the car may cover several racers; this one sits behind the wheel.
            $table->foreignId('driver_race_profile_id')->nullable()->after('user_id')
                ->constrained('user_race_profiles')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transport_offers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('driver_race_profile_id');
        });

        Schema::dropIfExists('transport_self_arrangements');
    }
};
