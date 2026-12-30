<?php

namespace Automatio\Laravel;

use Automatio\Client;
use Automatio\Laravel\Console\AskCommand;
use Illuminate\Support\ServiceProvider;

class AutomatioServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/automatio.php', 'automatio');

        $this->app->singleton(Automatio::class, fn ($app) => new Automatio(
            new Client((string) $app['config']['automatio.key'], new HttpTransport, 'laravel/'.$app->version()),
            $app['config'],
        ));
        $this->app->bind(Client::class, fn ($app) => $app->make(Automatio::class)->client());
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/automatio.php' => config_path('automatio.php')], 'automatio-config');
            $this->commands([AskCommand::class]);
        }
    }
}
