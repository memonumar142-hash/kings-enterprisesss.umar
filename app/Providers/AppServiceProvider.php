<?php

namespace App\Providers;

use App\Contracts\KingsAssistant;
use App\Services\RuleBasedAssistant;
use App\Support\Site;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(KingsAssistant::class, RuleBasedAssistant::class);
    }

    public function boot(): void
    {
        View::share('site', new Site());

        $this->useConfiguredUrlBehindLocalProxy();
    }

    /**
     * A local development proxy forwards requests to a private IP, which would
     * make generated links point at a host the visitor cannot reach. In that
     * case APP_URL is used instead. Set APP_URL to your domain in production.
     */
    protected function useConfiguredUrlBehindLocalProxy(): void
    {
        if (! $this->app->bound('request')) {
            return;
        }

        $host = request()->getHost();
        $configuredHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        $isPrivateIp = filter_var($host, FILTER_VALIDATE_IP) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;

        // The preview proxy forwards the public host over plain HTTP, so the
        // page would ask for http:// assets and the browser would block them
        // as mixed content. Use APP_URL for the private IP and for its own host.
        if (($isPrivateIp || ($configuredHost && $host === $configuredHost)) && config('app.url')) {
            URL::forceRootUrl(config('app.url'));

            if (str_starts_with((string) config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }
        }
    }
}
