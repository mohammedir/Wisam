<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

// إنشاء حساب المدير، أو إعادة تعيين كلمة مروره
Artisan::command('center:admin {email} {--name=المدير}', function () {
    $password = $this->secret('كلمة المرور (8 أحرف على الأقل، ولن تظهر أثناء الكتابة)');
    if (strlen((string) $password) < 8 || ! filter_var($this->argument('email'), FILTER_VALIDATE_EMAIL)) {
        $this->error('تحقق من البريد، ومن أن كلمة المرور 8 أحرف على الأقل.');

        return 1;
    }
    $user = User::updateOrCreate(['email' => $this->argument('email')], ['name' => $this->option('name'), 'password' => $password, 'is_admin' => true, 'active' => true]);
    $user->changePassword($password); // يُخرج الأجهزة المفتوحة على هذا الحساب
    $this->info('حساب المدير جاهز. سجّل الدخول من المتصفح.');
})->purpose('إنشاء حساب المدير');
