<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use App\Models\ConcernCategory;
use App\Models\Barangay;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

/** Place for app-wide setup. Nothing is needed here yet. */
class AppServiceProvider extends ServiceProvider
{
    /** Runs first: register services (none yet). */
    public function register(): void {}

    /** Runs after everything is registered: app-wide setup (none yet). */
    public function boot(): void
    {
        Mail::extend('brevo', function () {
            return (new BrevoTransportFactory)->create(
                new Dsn(
                    'brevo+api',
                    'default',
                    config('services.brevo.key')
                )
            );
        });

        if (app()->runningInConsole() && ! env('DB_CONNECTION')) return;
        try {
            if (Schema::hasTable('concern_categories')) {
                $categories = [];
                $defaults = config('concerns.categories');
                $environmentCategoryKeys = ConcernCategory::pluck('key')->all();
                foreach (ConcernCategory::where('is_active', true)->get() as $category) {
                    $categories[$category->key] = [
                        'label' => $category->name,
                        'cls' => $category->key === 'flood' ? 'flood' : ($category->key === 'health' ? 'health' : ($category->key === 'road' ? 'road' : ($category->key === 'fire' ? 'fire' : ($category->key === 'other' ? 'other' : 'waste')))),
                        'kw' => $category->keywords_en ?: [],
                        'selectable' => $defaults[$category->key]['selectable'] ?? true,
                    ];
                }
                foreach ($defaults as $key => $category) {
                    if (($category['selectable'] ?? true) === false && ! isset($categories[$key])) {
                        $categories[$key] = $category;
                    }
                }
                if ($categories) config(['concerns.categories' => $categories]);
                if ($environmentCategoryKeys) {
                    config(['concerns.environment_category_keys' => $environmentCategoryKeys]);
                }
            }
            if (Schema::hasTable('barangays')) {
                $barangays = Barangay::where('is_active', true)->orderBy('name')->pluck('name')->all();
                $coordinates = Barangay::where('is_active', true)->get()->mapWithKeys(fn ($barangay) => [$barangay->name => [(float)$barangay->latitude,(float)$barangay->longitude]])->all();
                if ($barangays) config(['concerns.barangays' => $barangays, 'concerns.barangay_coordinates' => $coordinates]);
            }
        } catch (\Throwable) {
            // Keep configured fallback values during migrations and setup.
        }
    }
}
