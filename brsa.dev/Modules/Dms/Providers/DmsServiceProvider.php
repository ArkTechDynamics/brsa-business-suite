<?php

namespace Modules\Dms\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\Dms\Console\MarkExpiredDocuments;
use Modules\Dms\Console\ProcessDocumentOcr;
use Modules\Dms\Console\PurgeDeletedDocuments;
use Modules\Dms\Entities\Document;
use Modules\Dms\Policies\DocumentPolicy;

class DmsServiceProvider extends ServiceProvider
{
    protected $moduleName = 'Dms';
    protected $moduleNameLower = 'dms';

    public function boot()
    {
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/Migrations'));

        Gate::policy(Document::class, DocumentPolicy::class);
        Blade::anonymousComponentNamespace('dms::components', 'dms');

        $this->registerCommands();
        $this->registerSchedule();
    }

    public function register()
    {
        $this->app->register(RouteServiceProvider::class);
        $this->registerDisks();
    }

    /**
     * Disque privé de la GED : racine public/documents (cf. .htaccess qui
     * interdit l'exécution PHP). Une configuration explicite du projet (S3 en
     * production) reste prioritaire.
     */
    protected function registerDisks(): void
    {
        if (! config('filesystems.disks.documents')) {
            config(['filesystems.disks.documents' => [
                'driver' => 'local',
                'root' => public_path('documents'),
                'url' => url('documents'),
                'visibility' => 'public',
                'throw' => false,
            ]]);
        }
    }

    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                PurgeDeletedDocuments::class,
                MarkExpiredDocuments::class,
                ProcessDocumentOcr::class,
            ]);
        }
    }

    protected function registerSchedule(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->app->booted(function () {
            Schedule::command('dms:purge-deleted')->daily();
            Schedule::command('dms:mark-expired')->daily();
        });
    }

    protected function registerConfig()
    {
        $this->publishes([
            module_path($this->moduleName, 'Config/config.php') => config_path($this->moduleNameLower . '.php'),
        ], 'config');
        $this->mergeConfigFrom(module_path($this->moduleName, 'Config/config.php'), $this->moduleNameLower);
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
