<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** قوائم النظام القابلة للتعديل، والجنس ورقم ولي الأمر، واسم حساب التحويل، وموعد أول دفعة. */
return new class extends Migration
{
    public function up(): void
    {
        $add = function (string $table, array $columns) {
            $missing = array_filter($columns, fn ($name) => ! Schema::hasColumn($table, $name), ARRAY_FILTER_USE_KEY);
            if ($missing) {
                Schema::table($table, function (Blueprint $t) use ($missing) {
                    foreach ($missing as $name => $length) {
                        $length ? $t->string($name, $length)->nullable() : $t->date($name)->nullable();
                    }
                });
            }
        };
        $add('students', ['gender' => 10, 'guardian_phone' => 40]);
        $add('payments', ['payer_account' => 150]);
        $add('enrollments', ['due_on' => 0]);

        if (Schema::hasTable('list_items')) {
            return;
        }
        Schema::create('list_items', function (Blueprint $t) {
            $t->id();
            $t->string('list', 20);
            $t->string('key', 60);
            $t->string('name', 60);
            $t->boolean('needs_account')->default(false);
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['list', 'key']);
        });
        $rows = [];
        $now = date('Y-m-d H:i:s');
        foreach (['expenses' => array_combine(config('center.expenses'), config('center.expenses')), 'methods' => config('center.methods'), 'types' => config('center.types')] as $list => $items) {
            foreach ($items as $key => $name) {
                $rows[] = ['list' => $list, 'key' => $key, 'name' => $name, 'needs_account' => $key === 'transfer' ? 1 : 0, 'active' => 1, 'created_at' => $now, 'updated_at' => $now];
            }
        }
        DB::table('list_items')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('list_items');
        Schema::table('students', fn (Blueprint $t) => $t->dropColumn(['gender', 'guardian_phone']));
        Schema::table('payments', fn (Blueprint $t) => $t->dropColumn(['payer_account']));
        Schema::table('enrollments', fn (Blueprint $t) => $t->dropColumn(['due_on']));
    }
};
