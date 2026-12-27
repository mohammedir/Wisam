<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // المدير يملك كل الصلاحيات، وغيره يملك ما حُدد له فقط.
        Gate::before(fn (User $user) => $user->is_admin ? true : null);
        foreach (config('center.permissions') as $group) {
            foreach (array_keys($group) as $ability) {
                Gate::define($ability, fn (User $user) => in_array($ability, $user->permissions ?? [], true));
            }
        }
        Gate::define('users.manage', fn (User $user) => false);
    }
}
