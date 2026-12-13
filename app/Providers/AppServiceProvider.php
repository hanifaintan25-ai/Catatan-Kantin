<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Helper rupiah(), rupiah_short(), change_percent(), percent_text().
        require_once app_path('Support/helpers.php');
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
    }
}
