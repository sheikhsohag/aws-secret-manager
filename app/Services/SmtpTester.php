<?php

namespace App\Services;

use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

/**
 * Checks SMTP credentials typed into the UI against the real server.
 * Nothing is saved: a one-off transport is built from the given values and thrown away.
 */
class SmtpTester
{
    /**
     * @param  array{host: string, port: int, encryption: string, username: ?string, password: ?string,
     *     timeout: int, verify_peer: bool, mode: string, from_address?: ?string, from_name?: ?string,
     *     to_address?: ?string, subject?: ?string, body?: ?string}  $input
     * @return array{ok: bool, message: string, debug: string, duration_ms: int}
     */
    public function run(array $input): array
    {
        $started = microtime(true);
        $transport = $this->transport($input);

        try {
            if ($input['mode'] === 'send') {
                $sent = $transport->send($this->email($input));
                $message = 'Login OK and the server accepted the test email'
                    .($sent?->getMessageId() ? ' (Message-ID: '.$sent->getMessageId().')' : '').'.';
                $debug = $sent?->getDebug() ?? '';
            } else {
                // start() runs EHLO, STARTTLS (when asked) and AUTH, then we hang up without sending.
                $transport->start();
                $debug = $transport->getStream()->getDebug();
                $message = 'Connected and logged in successfully. No email was sent.';
            }
            $transport->stop();
            $ok = true;
        } catch (TransportExceptionInterface $e) {
            $ok = false;
            $message = $e->getMessage();
            $debug = $e->getDebug() ?: $transport->getStream()->getDebug();
        } catch (Throwable $e) {
            $ok = false;
            $message = $e->getMessage();
            $debug = $transport->getStream()->getDebug();
        }

        return [
            'ok' => $ok,
            'message' => $this->redact($message, $input),
            'debug' => $this->redact($debug, $input),
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
        ];
    }

    private function transport(array $input): EsmtpTransport
    {
        // 'ssl' = implicit TLS (usually 465); 'tls' = STARTTLS required (usually 587); 'none' = plain text.
        $transport = new EsmtpTransport($input['host'], $input['port'], $input['encryption'] === 'ssl');

        if ($input['encryption'] === 'tls') {
            $transport->setRequireTls(true);
        } elseif ($input['encryption'] === 'none') {
            $transport->setAutoTls(false);
        }

        if (filled($input['username'] ?? null)) {
            $transport->setUsername($input['username']);
            $transport->setPassword((string) ($input['password'] ?? ''));
        }

        $stream = $transport->getStream();
        $stream->setTimeout($input['timeout']);

        if (! $input['verify_peer']) {
            $stream->setStreamOptions(['ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ]]);
        }

        return $transport;
    }

    private function email(array $input): Email
    {
        $body = filled($input['body'] ?? null)
            ? $input['body']
            : "This is a test email sent from the SMTP credential checker.\n\nHost: {$input['host']}:{$input['port']}\nSent at: ".now()->toDateTimeString();

        return (new Email)
            ->from(new Address($input['from_address'], (string) ($input['from_name'] ?? '')))
            ->to($input['to_address'])
            ->subject(filled($input['subject'] ?? null) ? $input['subject'] : 'SMTP test email')
            ->text($body);
    }

    /** Keep the password (plain or base64, as sent by AUTH LOGIN/PLAIN) out of what we show. */
    private function redact(string $text, array $input): string
    {
        $password = (string) ($input['password'] ?? '');
        if ($password === '') {
            return $text;
        }

        $user = (string) ($input['username'] ?? '');

        return str_replace([
            base64_encode("\0".$user."\0".$password),
            base64_encode($user."\0".$user."\0".$password),
            base64_encode($password),
            $password,
        ], '[redacted]', $text);
    }
}
