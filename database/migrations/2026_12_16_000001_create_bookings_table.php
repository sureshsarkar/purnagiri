<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_token', 24)->unique();
            $table->string('access_key', 48)->unique();          // private link key (never the Aadhaar etc.)
            $table->string('full_name');
            $table->text('aadhaar_number_encrypted')->nullable(); // Laravel Crypt (AES-256)
            $table->string('aadhaar_last_four', 4)->nullable();
            $table->string('identity_hash', 64)->nullable()->index(); // HMAC for duplicate detection only
            $table->string('mobile_number', 10)->index();
            $table->unsignedTinyInteger('age');
            $table->string('gender', 10)->index();
            $table->text('address');
            $table->decimal('ticket_amount', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('paid_amount', 10, 2)->default(0);     // cached sum of payments
            $table->decimal('refunded_amount', 10, 2)->default(0); // cached sum of refunds
            $table->string('booking_status', 20)->default('registered')->index();
            $table->string('payment_status', 20)->default('pending')->index();
            $table->string('dedupe_hash', 64)->index();
            $table->timestamp('consent_at')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('passenger_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 40);
            $table->string('private_file_path');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('file_size')->default(0);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('receipt_number', 30)->unique();
            $table->decimal('amount', 10, 2);
            $table->string('payment_method', 20);
            $table->string('transaction_reference')->nullable();
            $table->date('payment_date');
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('payment_date');
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->date('refund_date');
            $table->string('method', 20)->nullable();
            $table->string('reference')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('booking_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10)->default('booking'); // booking | payment
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_status_histories');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('passenger_documents');
        Schema::dropIfExists('bookings');
    }
};
