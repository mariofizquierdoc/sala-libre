<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('series_id')->nullable()->constrained('booking_series')->nullOnDelete();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->text('description');
            // Always "approved" in v1; reserved for public booking requests later.
            $table->string('status', 20)->default('approved');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->index(['room_id', 'starts_at']);
            $table->index('series_id');
            $table->index('starts_at');
        });

        DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_ends_after_starts CHECK (ends_at > starts_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
