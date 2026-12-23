<?php

namespace App\Providers;

use App\Models\PenempatanSdm;
use App\Models\PenerimaanBarang;
use App\Models\Pks;
use App\Models\PurchaseOrder;
use App\Models\TindakLanjut;
use App\Policies\PenempatanSdmPolicy;
use App\Policies\PenerimaanBarangPolicy;
use App\Policies\PksPolicy;
use App\Policies\PurchaseOrderPolicy;
use App\Policies\TindakLanjutPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(PurchaseOrder::class, PurchaseOrderPolicy::class);
        Gate::policy(PenerimaanBarang::class, PenerimaanBarangPolicy::class);
        Gate::policy(TindakLanjut::class, TindakLanjutPolicy::class);
        Gate::policy(Pks::class, PksPolicy::class);
        Gate::policy(PenempatanSdm::class, PenempatanSdmPolicy::class);
    }
}
