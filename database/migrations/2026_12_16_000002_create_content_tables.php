<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yatra_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('title_en')->nullable(); // used in PDFs (no complex-script shaping in DomPDF)
            $table->string('destination')->nullable();
            $table->date('event_date');
            $table->time('event_time');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->string('status', 10)->default('active');
        });

        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('title_en')->nullable();
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->longText('history')->nullable();
            $table->longText('significance')->nullable();
            $table->longText('darshan_info')->nullable();
            $table->longText('instructions')->nullable();
            $table->longText('travel_info')->nullable();
            $table->longText('documents_info')->nullable();
            $table->string('banner_image')->nullable();
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->string('status', 10)->default('active');
            $table->timestamps();
        });

        Schema::create('galleries', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('image');
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->string('status', 10)->default('active');
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key')->unique();
            $table->longText('setting_value')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 80)->index();
            $table->string('entity_type', 60)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('galleries');
        Schema::dropIfExists('destinations');
        Schema::dropIfExists('yatra_schedules');
    }
};
