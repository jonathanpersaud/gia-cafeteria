<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends mail through Brevo's transactional email API (POST /v3/smtp/email)
 * using an API key, so no SMTP port needs to be open on the server.
 */
class BrevoApiTransport extends AbstractTransport
{
    public const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    public function __construct(private readonly string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $envelope = $message->getEnvelope();
        $person = fn (Address $a) => array_filter(['email' => $a->getAddress(), 'name' => $a->getName() ?: null]);

        $payload = array_filter([
            'sender' => $person($envelope->getSender()),
            'to' => array_map($person, $email->getTo()),
            'cc' => array_map($person, $email->getCc()) ?: null,
            'bcc' => array_map($person, $email->getBcc()) ?: null,
            'replyTo' => ($r = $email->getReplyTo()[0] ?? null) ? $person($r) : null,
            'subject' => $email->getSubject(),
            'htmlContent' => $email->getHtmlBody(),
            'textContent' => $email->getTextBody(),
            'attachment' => array_map(fn ($a) => ['name' => $a->getFilename(), 'content' => base64_encode($a->getBody())], $email->getAttachments()) ?: null,
        ]);

        $response = Http::withHeaders(['api-key' => $this->apiKey, 'accept' => 'application/json'])
            ->timeout(20)->post(self::ENDPOINT, $payload);

        if (! $response->successful()) {
            throw new TransportException('Brevo rejected the email: '.($response->json('message') ?? $response->status()));
        }

        if ($id = $response->json('messageId')) {
            $message->setMessageId(trim($id, '<>'));
        }
    }

    public function __toString(): string
    {
        return 'brevo+api://default';
    }
}
