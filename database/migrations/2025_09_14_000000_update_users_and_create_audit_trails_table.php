<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'first_name')) {
                $table->string('first_name')->nullable()->after('name');
            }
            if (!Schema::hasColumn('users', 'last_name')) {
                $table->string('last_name')->nullable()->after('first_name');
            }
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('student')->after('email');
            }
            if (!Schema::hasColumn('users', 'status')) {
                $table->string('status')->default('active')->after('role');
            }
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone')->nullable()->after('status');
            }
            if (!Schema::hasColumn('users', 'student_id')) {
                $table->string('student_id')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('users', 'must_change_password')) {
                $table->boolean('must_change_password')->default(true)->after('password');
            }
            if (!Schema::hasColumn('users', 'profile_picture')) {
                $table->string('profile_picture')->nullable()->after('must_change_password');
            }
            if (!Schema::hasColumn('users', 'tags')) {
                $table->json('tags')->nullable()->after('profile_picture');
            }
            if (!Schema::hasColumn('users', 'rescuer_id')) {
                $table->string('rescuer_id')->nullable()->after('tags');
            }
            if (!Schema::hasColumn('users', 'require_otp')) {
                $table->boolean('require_otp')->default(false)->after('rescuer_id');
            }
        });

        if (!Schema::hasTable('audit_trails')) {
            Schema::create('audit_trails', function (Blueprint $table) {
                $table->id();
                $table->string('action');
                $table->string('initiator');
                $table->string('initiator_role')->nullable();
                $table->string('account_updated');
                $table->text('details')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('audit_trails')) {
            Schema::dropIfExists('audit_trails');
        }

        Schema::table('users', function (Blueprint $table) {
            foreach ([
                'first_name','last_name','role','status','phone','student_id','must_change_password',
                'profile_picture','tags','rescuer_id','require_otp'
            ] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
