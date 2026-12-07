# Inboxroad Laravel mail driver

Requires PHP 8.2+ and Laravel 11 or 12. During local development, add this checkout as a [Composer path repository](https://getcomposer.org/doc/05-repositories.md#path) and require `inboxroad/laravel-driver` from that path. Laravel discovers the service provider automatically.

Set `INBOXROAD_API_KEY` in your environment. In `config/services.php` add:

```php
'inboxroad' => ['key' => env('INBOXROAD_API_KEY')],
```

In `config/mail.php`, add this entry under `mailers`:

```php
'inboxroad' => ['transport' => 'inboxroad'],
```

Set `MAIL_MAILER=inboxroad` and configure a verified `MAIL_FROM_ADDRESS`. Send existing Laravel mailables as usual:

```php
Mail::to('recipient@example.com')->send(new WelcomeMail());
```

The Inboxroad endpoint accepts one To recipient plus CC and BCC. The transport supports plain text, HTML, Reply-To and attachments. Inline content-ID attachments require a different transport.

Run `composer install` and `php transport_test.php` to verify the driver without sending email.
