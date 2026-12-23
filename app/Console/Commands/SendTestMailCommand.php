<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendTestMailCommand extends Command
{
    protected $signature = 'mail:test {email : Recipient email address}';

    protected $description = 'Send a branded test email to verify the configured mail transport';

    public function handle(): int
    {
        $recipient = (string) $this->argument('email');

        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->error("Invalid email address: {$recipient}");

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default');
        $host = (string) config('mail.mailers.smtp.host');
        $port = (string) config('mail.mailers.smtp.port');
        $from = (string) config('mail.from.address');

        $this->info("Sending test email to {$recipient} via [{$mailer}] ({$host}:{$port}) from [{$from}]...");

        Mail::send('emails.test-email', [
            'mailer' => $mailer,
            'host' => $host,
            'port' => $port,
            'fromAddress' => $from,
            'replyToAddress' => (string) config('mail.reply_to.address'),
            'sentAt' => now()->format('d M Y, H:i T'),
        ], function ($message) use ($recipient): void {
            $message->to($recipient)->subject('LivCCI Portal — Test Email');
        });

        $this->info('Test email dispatched successfully.');

        return self::SUCCESS;
    }
}
