<?php

namespace Modules\Portal\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Portal\Services\CallbackProcessor;
use Modules\Portal\Services\OrangeMoneyService;
use Modules\Portal\Services\PaymentTransactionService;
use Modules\Portal\Services\WavePaymentService;

class PortalServiceProvider extends ServiceProvider
{
    protected $moduleName = 'Portal';
    protected $moduleNameLower = 'portal';

    public function boot()
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/Migrations'));
    }

    public function register()
    {
        $this->app->register(RouteServiceProvider::class);
        $this->registerPaymentServices();
    }

    protected function registerPaymentServices(): void
    {
        $this->app->singleton(PaymentTransactionService::class);
        $this->app->singleton(CallbackProcessor::class, function ($app) {
            return new CallbackProcessor($app->make(PaymentTransactionService::class));
        });

        $this->app->bind(WavePaymentService::class, function ($app) {
            return new WavePaymentService(
                (array) $app['config']->get('portal.payments.wave', []),
                $app->make(PaymentTransactionService::class),
                $app->make(CallbackProcessor::class)
            );
        });

        $this->app->bind(OrangeMoneyService::class, function ($app) {
            return new OrangeMoneyService(
                (array) $app['config']->get('portal.payments.orange_money', []),
                $app->make(PaymentTransactionService::class),
                $app->make(CallbackProcessor::class)
            );
        });
    }

    protected function registerConfig()
    {
        $this->publishes([
            module_path($this->moduleName, 'Config/portal.php') => config_path($this->moduleNameLower . '.php'),
        ], 'config');
        $this->mergeConfigFrom(module_path($this->moduleName, 'Config/portal.php'), $this->moduleNameLower);
    }

    protected function registerViews()
    {
        $viewPath = resource_path('views/modules/' . $this->moduleNameLower);
        $sourcePath = module_path($this->moduleName, 'Resources/views');

        $this->publishes([$sourcePath => $viewPath], ['views', $this->moduleNameLower . '-module-views']);
        $this->loadViewsFrom($sourcePath, $this->moduleNameLower);
    }

    protected function registerTranslations()
    {
        $langPath = resource_path('lang/modules/' . $this->moduleNameLower);

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $this->moduleNameLower);
        } else {
            $this->loadTranslationsFrom(module_path($this->moduleName, 'Resources/lang'), $this->moduleNameLower);
        }
    }
}
