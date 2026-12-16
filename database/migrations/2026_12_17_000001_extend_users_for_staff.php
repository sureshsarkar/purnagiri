<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('employee_id', 20)->nullable()->unique()->after('id');
            $t->string('full_name')->nullable()->after('name');
            $t->string('mobile_number', 10)->nullable()->after('email');
            $t->string('gender', 10)->nullable();
            $t->string('profile_photo')->nullable();
            $t->text('address')->nullable();
            $t->string('designation', 100)->nullable();
            $t->string('account_status', 12)->default('active')->index();      // active | inactive | blocked | archived
            $t->string('data_access_scope', 10)->default('own');               // all | own | assigned
            $t->boolean('must_change_password')->default(false);
            $t->timestamp('last_login_at')->nullable();
            $t->string('last_login_ip', 45)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        });

        // Safety: a new user must NEVER default to the legacy super-admin marker.
        Schema::table('users', fn (Blueprint $t) => $t->string('role', 30)->default('staff')->change());

        // Existing accounts are the original Super Admin(s): keep full access.
        DB::table('users')->update(['data_access_scope' => 'all', 'full_name' => DB::raw('name')]);

        Schema::create('staff_permission_overrides', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $t->string('effect', 5);                                            // allow | deny
            $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'permission_id']);
        });

        Schema::create('staff_record_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
            $t->string('assignable_type', 60);
            $t->unsignedBigInteger('assignable_id');
            $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('assigned_at')->useCurrent();
            $t->unique(['staff_id', 'assignable_type', 'assignable_id'], 'staff_assign_unique');
            $t->index(['assignable_type', 'assignable_id']);
        });

        Schema::create('staff_activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('staff_name', 120)->nullable();      // snapshot so history survives renames/deletes
            $t->string('module', 40)->nullable()->index();
            $t->string('action', 80)->index();
            $t->string('entity_type', 60)->nullable();
            $t->unsignedBigInteger('entity_id')->nullable();
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->string('status', 10)->default('success');   // success | failed | denied
            $t->timestamp('created_at')->useCurrent()->index();
            $t->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_activity_logs');
        Schema::dropIfExists('staff_record_assignments');
        Schema::dropIfExists('staff_permission_overrides');
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('created_by');
            $t->dropColumn(['employee_id', 'full_name', 'mobile_number', 'gender', 'profile_photo', 'address', 'designation', 'account_status', 'data_access_scope', 'must_change_password', 'last_login_at', 'last_login_ip']);
        });
    }
};
