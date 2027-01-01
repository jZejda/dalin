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
        Schema::table('transport_requests', function (Blueprint $table): void {
            // NULL user = a blocked seat, described only by the note.
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreignId('user_race_profile_id')->nullable()->after('user_id')
                ->constrained('user_race_profiles')->nullOnDelete();
            // NULL = the passenger asked for the seat themselves.
            $table->foreignId('added_by_user_id')->nullable()->after('user_race_profile_id')
                ->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations. Blocked seats stay in the table, so user_id remains nullable.
     */
    public function down(): void
    {
        Schema::table('transport_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_race_profile_id');
            $table->dropConstrainedForeignId('added_by_user_id');
        });
    }
};
