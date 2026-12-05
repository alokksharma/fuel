<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Roles Table
        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('guard_name')->default('web');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('roles', function (Blueprint $table) {
                if (! Schema::hasColumn('roles', 'slug')) {
                    $table->string('slug')->nullable()->after('name');
                }
                if (! Schema::hasColumn('roles', 'description')) {
                    $table->text('description')->nullable()->after('slug');
                }
            });
        }

        // 2. Permissions Table
        if (! Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('module')->nullable();
                $table->string('guard_name')->default('web');
                $table->text('description')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('permissions', function (Blueprint $table) {
                if (! Schema::hasColumn('permissions', 'slug')) {
                    $table->string('slug')->nullable()->after('name');
                }
                if (! Schema::hasColumn('permissions', 'module')) {
                    $table->string('module')->nullable()->after('slug');
                }
                if (! Schema::hasColumn('permissions', 'description')) {
                    $table->text('description')->nullable()->after('module');
                }
            });
        }

        // 3. role_user Pivot Table (User-role mapping)
        if (! Schema::hasTable('role_user')) {
            Schema::create('role_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['user_id', 'role_id']);
            });
        }

        // 4. permission_role Pivot Table (Role permissions)
        if (! Schema::hasTable('permission_role')) {
            Schema::create('permission_role', function (Blueprint $table) {
                $table->id();
                $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['permission_id', 'role_id']);
            });
        }

        // 5. activity_logs Table (User activity history)
        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action'); // e.g. login, logout, create_user, update_role
                $table->text('description')->nullable();
                $table->string('subject_type')->nullable(); // Target model class
                $table->unsignedBigInteger('subject_id')->nullable(); // Target model ID
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->json('properties')->nullable(); // Changed attributes or metadata
                $table->timestamps();

                $table->index(['user_id', 'action']);
                $table->index(['subject_type', 'subject_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
    }
};
