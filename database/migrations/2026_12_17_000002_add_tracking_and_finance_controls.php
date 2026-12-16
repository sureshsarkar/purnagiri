<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            foreach (['created_by', 'updated_by', 'assigned_to', 'confirmed_by', 'cancelled_by'] as $c) {
                $t->foreignId($c)->nullable()->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('payments', function (Blueprint $t) {
            // recorded_by = the staff member who collected the money.
            $t->timestamp('collected_at')->nullable();
            $t->timestamp('reconciled_at')->nullable();
            $t->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->index('recorded_by');
        });

        Schema::table('passenger_documents', function (Blueprint $t) {
            $t->string('verification_status', 10)->default('pending')->index(); // pending | verified | approved | rejected
            $t->text('verification_remarks')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('verified_at')->nullable();
        });

        Schema::table('refunds', function (Blueprint $t) {
            $t->string('status', 10)->default('approved')->index();             // pending | approved | rejected
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->text('decision_note')->nullable();
        });

        // Corrections to a recorded payment never overwrite history silently: they are requests that need approval.
        Schema::create('payment_adjustments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->decimal('old_amount', 10, 2);
            $t->decimal('new_amount', 10, 2);
            $t->string('old_method', 20)->nullable();
            $t->string('new_method', 20)->nullable();
            $t->string('old_reference')->nullable();
            $t->string('new_reference')->nullable();
            $t->text('reason');
            $t->string('status', 10)->default('pending')->index();               // pending | approved | rejected
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->text('decision_note')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_adjustments');
        Schema::table('refunds', fn (Blueprint $t) => $t->dropConstrainedForeignId('approved_by'));
        Schema::table('refunds', fn (Blueprint $t) => $t->dropColumn(['status', 'approved_at', 'decision_note']));
        Schema::table('passenger_documents', fn (Blueprint $t) => $t->dropConstrainedForeignId('verified_by'));
        Schema::table('passenger_documents', fn (Blueprint $t) => $t->dropColumn(['verification_status', 'verification_remarks', 'verified_at']));
        Schema::table('payments', fn (Blueprint $t) => $t->dropConstrainedForeignId('reconciled_by'));
        Schema::table('payments', fn (Blueprint $t) => $t->dropColumn(['collected_at', 'reconciled_at']));
        Schema::table('bookings', function (Blueprint $t) {
            foreach (['created_by', 'updated_by', 'assigned_to', 'confirmed_by', 'cancelled_by'] as $c) {
                $t->dropConstrainedForeignId($c);
            }
        });
    }
};
