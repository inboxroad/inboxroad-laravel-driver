<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Http\Client\Factory;
use Inboxroad\Laravel\InboxroadTransport;
use Symfony\Component\Mime\Email;

$http = new Factory();
$http->fake(['webapi.inboxroad.com/*' => $http->response(['message_id' => 'example'], 200)]);
$transport = new InboxroadTransport($http, 'test-key');

$sent = $transport->send((new Email())->from('sender@example.com')->to('to@example.com')
    ->cc('cc@example.com')->bcc('bcc@example.com')->subject('Example')->text('Hello'));

$requests = $http->recorded();
if ($requests->count() !== 1) {
    throw new RuntimeException('Expected exactly one Inboxroad request');
}
[$request] = $requests->first();
if (
    $request->url() !== 'https://webapi.inboxroad.com/api/v1/messages'
    || !$request->hasHeader('X-API-Key', 'test-key')
    || $request['to_email'] !== 'to@example.com'
    || $request['cc'] !== ['cc@example.com']
    || $request['bcc'] !== ['bcc@example.com']
) {
    throw new RuntimeException('Unexpected Inboxroad request payload');
}

if ($sent?->getMessageId() !== 'example') {
    throw new RuntimeException('Unexpected Inboxroad message ID');
}
