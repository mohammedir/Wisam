<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** ينشئ الجدول إن لم يكن موجوداً، فيمكن إعادة migrate بأمان إذا توقف في منتصفه. */
    private function make(string $table, Closure $columns): void
    {
        if (! Schema::hasTable($table)) {
            Schema::create($table, $columns);
        }
    }

    public function up(): void
    {
        $this->make('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key', 60)->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });
        $this->make('rooms', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->unsignedInteger('capacity')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        $this->make('teachers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('phone', 40)->nullable();
            $t->decimal('monthly_salary', 12, 3)->default(0);
            $t->text('notes')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        $this->make('users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('email')->unique();
            $t->string('password');
            $t->boolean('is_admin')->default(false);
            $t->boolean('active')->default(true);
            $t->json('permissions')->nullable();
            $t->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete();
            $t->rememberToken();
            $t->timestamps();
        });
        // جدول users الافتراضي في Laravel تنقصه أعمدة الصلاحيات
        $missing = array_filter(['is_admin', 'active', 'permissions', 'teacher_id'], fn ($c) => ! Schema::hasColumn('users', $c));
        if ($missing) {
            Schema::table('users', function (Blueprint $t) use ($missing) {
                foreach ($missing as $column) {
                    match ($column) {
                        'is_admin' => $t->boolean('is_admin')->default(false),
                        'active' => $t->boolean('active')->default(true),
                        'permissions' => $t->json('permissions')->nullable(),
                        'teacher_id' => $t->foreignId('teacher_id')->nullable()->constrained()->nullOnDelete(),
                    };
                }
            });
        }
        $this->make('courses', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $t->string('billing', 20);
            $t->decimal('price', 12, 3);
            $t->unsignedInteger('package_size')->nullable();
            $t->boolean('charge_absent')->default(false);
            $t->string('teacher_pay', 20);
            $t->decimal('teacher_pay_value', 12, 3)->default(0);
            $t->date('starts_on');
            $t->date('ends_on')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        $this->make('students', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150)->index();
            $t->string('grade', 80)->nullable();
            $t->string('guardian', 150)->nullable();
            $t->string('phone', 40)->nullable();
            $t->text('notes')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        $this->make('enrollments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->restrictOnDelete();
            $t->foreignId('student_id')->constrained()->restrictOnDelete();
            $t->decimal('price', 12, 3);
            $t->decimal('adjustment', 12, 3)->default(0);
            $t->string('adjustment_note')->nullable();
            $t->date('joined_on');
            $t->date('left_on')->nullable();
            $t->timestamps();
            $t->unique(['course_id', 'student_id']);
        });
        $this->make('class_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->restrictOnDelete();
            $t->foreignId('room_id')->constrained()->restrictOnDelete();
            $t->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $t->string('type', 20)->default('normal');
            $t->date('date');
            $t->string('starts_at', 5);
            $t->string('ends_at', 5);
            $t->string('status', 20)->default('planned');
            $t->decimal('teacher_fee', 12, 3)->default(0);
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['date', 'room_id']);
            $t->index(['teacher_id', 'date']);
        });
        $this->make('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('class_session_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained()->restrictOnDelete();
            $t->foreignId('student_id')->constrained()->restrictOnDelete();
            $t->boolean('present');
            $t->timestamps();
            $t->unique(['class_session_id', 'student_id']);
            $t->index(['course_id', 'student_id']);
        });
        $this->make('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->restrictOnDelete();
            $t->foreignId('course_id')->constrained()->restrictOnDelete();
            $t->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $t->decimal('amount', 12, 3);
            $t->decimal('teacher_share', 12, 3)->default(0);
            $t->string('method', 20);
            $t->date('paid_on')->index();
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('voided_at')->nullable();
            $t->timestamps();
            $t->index(['course_id', 'student_id']);
        });
        $this->make('payouts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $t->foreignId('course_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('month', 7)->nullable();
            $t->decimal('amount', 12, 3);
            $t->string('method', 20);
            $t->date('paid_on')->index();
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('voided_at')->nullable();
            $t->timestamps();
        });
        $this->make('expenses', function (Blueprint $t) {
            $t->id();
            $t->string('title', 150);
            $t->string('category', 60);
            $t->decimal('amount', 12, 3);
            $t->date('spent_on')->index();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['expenses', 'payouts', 'payments', 'attendances', 'class_sessions', 'enrollments', 'students', 'courses', 'users', 'teachers', 'rooms', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
