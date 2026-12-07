<?php

declare(strict_types=1);

namespace Inboxroad\Laravel;

use Illuminate\Http\Client\Factory;
use Illuminate\Mail\MailManager;
use Illuminate\Support\ServiceProvider;

final class InboxroadServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->callAfterResolving('mail.manager', function (MailManager $manager): void {
            $manager->extend('inboxroad', function (array $config): InboxroadTransport {
                return new InboxroadTransport(
                    $this->app->make(Factory::class),
                    (string) ($config['key'] ?? $this->app['config']->get('services.inboxroad.key')),
                );
            });
        });
    }
}
