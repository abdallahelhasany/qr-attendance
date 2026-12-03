<?php

namespace App\Providers;

use App\Models\ClassSession;
use App\Models\Group;
use App\Policies\ClassSessionPolicy;
use App\Policies\GroupPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Group::class, GroupPolicy::class);
        Gate::policy(ClassSession::class, ClassSessionPolicy::class);
    }
}
