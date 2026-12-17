<?php

namespace App\Libraries;

class Mailer
{
    /** @return ?string pesan galat, null bila terkirim */
    public static function send(string $to, string $subject, string $html): ?string
    {
        $s = Settings::all();
        if ($s['smtp_host'] === '' || $s['mail_from'] === '') {
            return 'SMTP belum diatur di menu Pengaturan.';
        }
        $email = service('email', null, false);
        $email->initialize([
            'protocol' => 'smtp', 'SMTPHost' => $s['smtp_host'], 'SMTPPort' => (int) $s['smtp_port'],
            'SMTPUser' => $s['smtp_user'], 'SMTPPass' => Settings::decrypt($s['smtp_pass']),
            'SMTPCrypto' => $s['smtp_crypto'] === 'none' ? '' : $s['smtp_crypto'],
            'SMTPTimeout' => 15, 'mailType' => 'html', 'charset' => 'UTF-8', 'newline' => "\r\n", 'CRLF' => "\r\n",
        ]);
        $email->setFrom($s['mail_from'], $s['mail_from_name']);
        $email->setTo($to);
        $email->setSubject($subject);
        $email->setMessage($html);
        try {
            if ($email->send(false)) {
                return null;
            }

            return trim(strip_tags($email->printDebugger([])));
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }
}
