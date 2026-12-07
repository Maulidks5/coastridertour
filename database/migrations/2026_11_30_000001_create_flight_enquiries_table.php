<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_enquiries', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->string('name', 120);
            $table->string('email', 190);
            $table->string('phone', 40)->nullable();
            $table->string('origin', 100);
            $table->string('destination', 100);
            $table->string('trip_type', 12);
            $table->date('departure_date');
            $table->date('return_date')->nullable();
            $table->unsignedTinyInteger('adults');
            $table->unsignedTinyInteger('children');
            $table->unsignedTinyInteger('infants');
            $table->string('cabin', 20);
            $table->text('notes')->nullable();
            $table->string('status', 24)->default('new')->index();
            $table->decimal('quote_total', 12, 2)->nullable();
            $table->char('quote_currency', 3)->nullable();
            $table->dateTime('quote_expires_at')->nullable();
            $table->text('quote_details')->nullable();
            $table->string('booking_reference', 40)->nullable();
            $table->text('ticket_details')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_enquiries');
    }
};
