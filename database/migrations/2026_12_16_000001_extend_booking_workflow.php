<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->uuid('submission_key')->nullable()->unique();
            $table->string('quote_status', 20)->nullable()->index();
            $table->unsignedInteger('accepted_quote_revision')->nullable();
            $table->json('quote_revisions')->nullable();
            $table->json('payment_entries')->nullable();
            $table->json('workflow_events')->nullable();
            $table->foreignId('follow_up_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('follow_up_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('follow_up_user_id');
            $table->dropUnique(['submission_key']);
            $table->dropIndex(['quote_status']);
            $table->dropIndex(['follow_up_at']);
            $table->dropColumn(['submission_key', 'quote_status', 'accepted_quote_revision',
                'quote_revisions', 'payment_entries', 'workflow_events', 'follow_up_at']);
        });
    }
};
