<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** تاريخ الميلاد ومكان السكن ومهنة ولي الأمر. لا يمس بيانات الطلاب الموجودة. */
return new class extends Migration
{
    private array $columns = ['birth_date', 'address', 'guardian_job'];

    public function up(): void
    {
        $missing = array_filter($this->columns, fn ($c) => ! Schema::hasColumn('students', $c));
        if (! $missing) {
            return;
        }
        Schema::table('students', function (Blueprint $t) use ($missing) {
            foreach ($missing as $column) {
                $column === 'birth_date' ? $t->date($column)->nullable() : $t->string($column, 200)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', fn (Blueprint $t) => $t->dropColumn($this->columns));
    }
};
