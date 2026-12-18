<?php
declare(strict_types=1);

/**
 * Lightweight Mailer Helper
 * Uses PHP mail() when configured and logs outgoing emails in local/dev environments.
 */
final class Mailer
{
    public static function send(string $toEmail, string $subject, string $htmlBody): bool
    {
        $fromName  = (string) Config::get('mail.from_name', 'MenuQR SaaS');
        $fromEmail = (string) Config::get('mail.from_email', 'noreply@example.com');

        // Always log outgoing mail in debug/local mode so password resets can be tested without SMTP.
        if (Config::get('app.debug', false)) {
            $logsDir = (string) Config::get('paths.logs');
            if (!is_dir($logsDir)) {
                @mkdir($logsDir, 0755, true);
            }
            $entry = sprintf(
                "[%s] TO: %s | SUBJECT: %s\n%s\n%s\n",
                date('Y-m-d H:i:s'),
                $toEmail,
                $subject,
                strip_tags($htmlBody),
                str_repeat('-', 60)
            );
            @file_put_contents($logsDir . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
        }

        if ((string) Config::get('app.env', 'local') === 'local') {
            return true;
        }

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . " <{$fromEmail}>",
        ];

        return @mail($toEmail, $subject, $htmlBody, implode("\r\n", $headers));
    }
}
