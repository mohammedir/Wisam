<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** سجل العمليات القادمة من أجهزة كانت بلا إنترنت. الرقم الفريد يمنع تسجيل العملية مرتين. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sync_operations')) {
            return;
        }
        Schema::create('sync_operations', function (Blueprint $t) {
            $t->id();
            $t->string('uuid', 36)->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 40);
            $t->foreignId('model_id')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_operations');
    }
};
