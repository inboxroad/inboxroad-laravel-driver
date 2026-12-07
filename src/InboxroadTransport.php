<?php

declare(strict_types=1);

namespace Inboxroad\Laravel;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

final class InboxroadTransport extends AbstractTransport
{
    public function __construct(private Factory $http, private string $key)
    {
        parent::__construct();
        if (trim($key) === '') {
            throw new TransportException('An Inboxroad API key is required.');
        }
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $recipients = $message->getEnvelope()->getRecipients();
        $allowed = array_fill_keys(array_map(
            static fn (Address $address): string => $address->getAddress(),
            $recipients,
        ), true);
        $to = array_values(array_filter($email->getTo(), static fn (Address $a): bool => isset($allowed[$a->getAddress()])));
        if (count($to) !== 1) {
            throw new TransportException('Inboxroad requires one To recipient per message.');
        }

        $consumed = [$to[0]->getAddress() => true];
        $take = static function (array $addresses) use ($allowed, &$consumed): array {
            $result = [];
            foreach ($addresses as $address) {
                $value = $address->getAddress();
                if (isset($allowed[$value]) && !isset($consumed[$value])) {
                    $result[] = $value;
                    $consumed[$value] = true;
                }
            }
            return $result;
        };
        $cc = $take($email->getCc());
        $bcc = $take($recipients);
        $sender = $message->getEnvelope()->getSender();
        $replyTo = $email->getReplyTo()[0] ?? null;
        $payload = array_filter([
            'from_email' => $sender->getAddress(),
            'from_name' => ($email->getFrom()[0] ?? null)?->getName(),
            'to_email' => $to[0]->getAddress(),
            'to_name' => $to[0]->getName(),
            'subject' => $email->getSubject(),
            'text' => $email->getTextBody(),
            'html' => $email->getHtmlBody(),
            'reply_to_email' => $replyTo?->getAddress(),
            'reply_to_name' => $replyTo?->getName(),
            'cc' => $cc,
            'bcc' => $bcc,
            'attachments' => array_map(static fn ($part): array => [
                'filename' => $part->getFilename() ?? 'attachment',
                'mime_type' => $part->getMediaType() . '/' . $part->getMediaSubtype(),
                'file_data' => base64_encode($part->getBody()),
            ], $email->getAttachments()),
        ], static fn ($value): bool => $value !== null && $value !== '' && $value !== []);

        try {
            $response = $this->http->withHeaders(['X-API-Key' => $this->key])
                ->acceptJson()->withoutRedirecting()->timeout(30)
                ->post('https://webapi.inboxroad.com/api/v1/messages', $payload);
        } catch (ConnectionException) {
            throw new TransportException('Could not complete the request to Inboxroad.');
        }

        if (!$response->successful()) {
            throw new TransportException('Inboxroad API returned HTTP ' . $response->status() . '.');
        }
        $id = $response->json('message_id');
        if (is_string($id) && $id !== '') {
            $message->setMessageId($id);
        }
    }

    public function __toString(): string
    {
        return 'inboxroad';
    }
}
