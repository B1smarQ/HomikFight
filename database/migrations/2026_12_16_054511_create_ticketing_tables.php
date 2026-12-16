<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('venue');
            $table->string('address');
            $table->dateTime('starts_at');
            $table->date('starts_on');
            $table->dateTime('ends_at');
            $table->string('timezone', 64);
            $table->unsignedInteger('capacity');
            $table->string('status')->default('draft');
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();
            $table->index(['status', 'starts_at']);
            $table->index(['team_id', 'starts_at']);
        });
        Schema::create('hamsters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->text('description');
            $table->timestamps();
        });
        Schema::create('bouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('first_hamster_id')->constrained('hamsters')->restrictOnDelete();
            $table->foreignId('second_hamster_id')->constrained('hamsters')->restrictOnDelete();
            $table->unsignedInteger('position');
            $table->timestamps();
            $table->unique(['event_id', 'position']);
        });
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->string('number', 32)->unique();
            $table->uuid('request_key');
            $table->string('status')->default('confirmed');
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'request_key']);
            $table->index(['event_id', 'status']);
        });
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('code', 64)->unique();
            $table->string('status')->default('valid');
            $table->dateTime('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('bouts');
        Schema::dropIfExists('hamsters');
        Schema::dropIfExists('events');
    }
};
