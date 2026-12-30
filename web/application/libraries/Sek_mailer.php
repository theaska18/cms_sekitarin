<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Transactional email sender.
 *
 * Uses the Brevo transactional API when BREVO_API_KEY is set, then plain SMTP
 * when SMTP_HOST is configured. Without either the token is written to
 * application/logs/sekitar-mail.log so local development keeps working.
 *
 * Language: the app sends Accept-Language; Indonesian and English are shipped,
 * every other language falls back to English.
 */
class Sek_mailer
{
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    public function send_token($email, $purpose, $token, $ttl_seconds)
    {
        $purpose = (string) $purpose;
        $token = (string) $token;
        $lang = $this->request_language();
        $copy = $this->copy($lang, $purpose);
        $minutes = max(1, (int) round(((int) $ttl_seconds) / 60));
        $link = $this->action_link($purpose, $token, $lang);

        $intro = $copy['intro'];
        $action = $copy['action'];
        $outro = str_replace('{minutes}', (string) $minutes, $copy['outro']);

        $sent = $this->send_html(
            $email,
            $copy['subject'],
            $this->template($lang, $copy['subject'], $intro, $action, $link, $outro),
            $intro . "\n\n" . $link . "\n\n" . $outro
        );

        if (!$sent) {
            $this->log_token($email, $purpose, $token, $ttl_seconds);
        }
        return $sent;
    }

    /** Sends a 6-digit verification code for a sensitive account action. */
    public function send_otp($email, $purpose, $code, $ttl_seconds)
    {
        $email = trim((string) $email);
        $code = (string) $code;
        $lang = $this->request_language();
        $minutes = max(1, (int) round(((int) $ttl_seconds) / 60));
        $purpose = (string) $purpose;
        $labels_id = array(
            'payout_account' => 'mengubah rekening pencairan',
            'payout' => 'mengajukan pencairan saldo',
            'delete_account' => 'menghapus akun',
        );
        $labels_en = array(
            'payout_account' => 'change your payout account',
            'payout' => 'request a payout',
            'delete_account' => 'delete your account',
        );
        if ($lang === 'id') {
            $what = isset($labels_id[$purpose]) ? $labels_id[$purpose] : 'memverifikasi tindakan keamanan';
            $subject = 'Kode verifikasi ByDerr';
            $intro = 'Gunakan kode di bawah untuk ' . $what . '.';
            $outro = 'Kode berlaku ' . $minutes . ' menit. Jangan berikan kode ini kepada siapa pun, termasuk yang mengaku pihak ByDerr.';
            $automatic = 'Email otomatis dari ByDerr. Jika Anda tidak meminta kode ini, abaikan email ini dan ganti password.';
        } else {
            $what = isset($labels_en[$purpose]) ? $labels_en[$purpose] : 'verify a security action';
            $subject = 'Your ByDerr verification code';
            $intro = 'Use the code below to ' . $what . '.';
            $outro = 'This code is valid for ' . $minutes . ' minutes. Never share it with anyone, even someone claiming to be from ByDerr.';
            $automatic = 'Automatic email from ByDerr. If you did not request this code, ignore this email and change your password.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return FALSE;
        }
        $safe_code = html_escape($code);
        $html = '<!doctype html><html lang="' . ($lang === 'id' ? 'id' : 'en') . '"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>' . html_escape($subject) . '</title></head>'
            . '<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:28px 12px;"><tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:20px;overflow:hidden;">'
            . '<tr><td style="background:#1d4ed8;padding:22px 28px;color:#ffffff;font-size:20px;font-weight:800;">ByDerr</td></tr>'
            . '<tr><td style="padding:30px 28px 8px;"><h1 style="margin:0 0 12px;font-size:22px;">' . html_escape($subject) . '</h1>'
            . '<p style="margin:0;font-size:15px;line-height:1.65;color:#334155;">' . html_escape($intro) . '</p>'
            . '<p style="margin:22px 0;font-size:34px;letter-spacing:8px;font-weight:800;color:#1d4ed8;">' . $safe_code . '</p>'
            . '<p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">' . html_escape($outro) . '</p></td></tr>'
            . '<tr><td style="padding:18px 28px 28px;"><p style="margin:0;font-size:11px;color:#94a3b8;">' . html_escape($automatic) . '</p></td></tr>'
            . '</table></td></tr></table></body></html>';
        $text = $subject . "\n\n" . $intro . "\n\n" . $code . "\n\n" . $outro;
        $sent = $this->send_html($email, $subject, $html, $text);
        if (!$sent) {
            $this->log_token($email, 'otp_' . $purpose, $code, $ttl_seconds);
        }
        return $sent;
    }

    /** Returns 'id' or 'en' from the request's Accept-Language header. */
    private function request_language()
    {
        $header = '';
        if (isset($this->CI->input)) {
            $header = (string) $this->CI->input->get_request_header('Accept-Language', TRUE);
        }
        if ($header === '' && isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            $header = (string) $_SERVER['HTTP_ACCEPT_LANGUAGE'];
        }
        $header = strtolower(trim($header));
        return strpos($header, 'id') === 0 ? 'id' : 'en';
    }

    private function copy($lang, $purpose)
    {
        $verify = $purpose === 'verify_email';
        if ($lang === 'id') {
            return array(
                'subject' => $verify ? 'Verifikasi email ByDerr' : 'Atur ulang password ByDerr',
                'intro' => $verify
                    ? 'Terima kasih sudah mendaftar di ByDerr. Tekan tombol di bawah untuk memverifikasi email Anda.'
                    : 'Kami menerima permintaan untuk mengatur ulang password ByDerr Anda. Tekan tombol di bawah untuk membuat password baru.',
                'action' => $verify ? 'Verifikasi email' : 'Atur ulang password',
                'outro' => $verify
                    ? 'Tautan berlaku {minutes} menit. Jika Anda tidak mendaftar, abaikan email ini.'
                    : 'Tautan berlaku {minutes} menit. Jika Anda tidak meminta ini, abaikan email ini.',
                'fallback' => 'Jika tombol tidak berfungsi, buka tautan ini:',
                'automatic' => 'Email otomatis dari ByDerr. Jangan balas email ini.',
            );
        }
        return array(
            'subject' => $verify ? 'Verify your ByDerr email' : 'Reset your ByDerr password',
            'intro' => $verify
                ? 'Thanks for signing up to ByDerr. Tap the button below to verify your email.'
                : 'We received a request to reset your ByDerr password. Tap the button below to choose a new password.',
            'action' => $verify ? 'Verify email' : 'Reset password',
            'outro' => $verify
                ? 'This link is valid for {minutes} minutes. If you did not sign up, ignore this email.'
                : 'This link is valid for {minutes} minutes. If you did not request this, ignore this email.',
            'fallback' => 'If the button does not work, open this link:',
            'automatic' => 'Automatic email from ByDerr. Please do not reply.',
        );
    }

    private function action_link($purpose, $token, $lang)
    {
        $base = rtrim((string) (getenv('APP_PUBLIC_URL') ?: $this->CI->config->base_url()), '/');
        $path = $purpose === 'verify_email' ? 'verify-email' : 'reset-password';
        return $base . '/' . $path . '?token=' . rawurlencode($token) . '&lang=' . rawurlencode($lang);
    }

    private function send_html($to, $subject, $html, $text)
    {
        if ($this->send_brevo_api($to, $subject, $html, $text)) {
            return TRUE;
        }

        $host = trim((string) getenv('SMTP_HOST'));
        if ($host === '') {
            return FALSE;
        }

        $port = (int) (getenv('SMTP_PORT') ?: 587);
        $crypto = strtolower(trim((string) (getenv('SMTP_CRYPTO') ?: ($port === 465 ? 'ssl' : 'tls'))));
        $from = trim((string) (getenv('MAIL_FROM') ?: getenv('SMTP_USER')));
        $from_name = trim((string) (getenv('MAIL_FROM_NAME') ?: 'ByDerr'));

        $this->CI->load->library('email');
        $this->CI->email->clear(TRUE);
        $this->CI->email->initialize(array(
            'protocol' => 'smtp',
            'smtp_host' => $host,
            'smtp_port' => $port,
            'smtp_user' => (string) getenv('SMTP_USER'),
            'smtp_pass' => (string) getenv('SMTP_PASS'),
            'smtp_crypto' => $crypto,
            'smtp_timeout' => 15,
            'mailtype' => 'html',
            'charset' => 'utf-8',
            'newline' => "\r\n",
            'crlf' => "\r\n",
            'wordwrap' => TRUE,
        ));
        $this->CI->email->from($from, $from_name);
        $this->CI->email->to($to);
        $this->CI->email->subject($subject);
        $this->CI->email->message($html);
        $this->CI->email->set_alt_message($text);

        $ok = $this->CI->email->send(FALSE);
        if (!$ok) {
            log_message('error', 'Sekitar mail send failed for ' . $to . ': ' . strip_tags($this->CI->email->print_debugger(array('headers'))));
        }
        $this->CI->email->clear(TRUE);
        return (bool) $ok;
    }

    /** Sends through the Brevo transactional email API when a key is set. */
    private function send_brevo_api($to, $subject, $html, $text)
    {
        $key = trim((string) getenv('BREVO_API_KEY'));
        if ($key === '') {
            return FALSE;
        }
        $from = trim((string) (getenv('MAIL_FROM') ?: getenv('SMTP_USER')));
        if ($from === '') {
            log_message('error', 'Sekitar mail: BREVO_API_KEY is set but MAIL_FROM is empty.');
            return FALSE;
        }
        $from_name = trim((string) (getenv('MAIL_FROM_NAME') ?: 'ByDerr'));

        $payload = json_encode(array(
            'sender' => array('email' => $from, 'name' => $from_name),
            'to' => array(array('email' => $to)),
            'subject' => $subject,
            'htmlContent' => $html,
            'textContent' => $text,
        ));

        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt_array($ch, array(
            CURLOPT_POST => TRUE,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_TIMEOUT => 20,
            // Only the IPv4 egress address is allowlisted in Brevo.
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_HTTPHEADER => array(
                'accept: application/json',
                'content-type: application/json',
                'api-key: ' . $key,
            ),
        ));
        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($status >= 200 && $status < 300) {
            return TRUE;
        }
        log_message('error', 'Sekitar mail Brevo API failed for ' . $to . ': HTTP ' . $status
            . ' ' . ($error !== '' ? $error : substr((string) $response, 0, 500)));
        return FALSE;
    }

    private function template($lang, $title, $intro, $action, $link, $outro)
    {
        $lang = $lang === 'id' ? 'id' : 'en';
        $copy = $this->copy($lang, 'verify_email');
        $fallback = $copy['fallback'];
        $automatic = $copy['automatic'];
        $safe_title = html_escape($title);
        $safe_intro = html_escape($intro);
        $safe_action = html_escape($action);
        $safe_link = html_escape($link);
        $safe_outro = html_escape($outro);

        return '<!doctype html><html lang="' . $lang . '"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . $safe_title . '</title></head>'
            . '<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:28px 12px;">'
            . '<tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:20px;overflow:hidden;box-shadow:0 10px 30px rgba(15,23,42,0.08);">'
            . '<tr><td style="background:#1d4ed8;padding:22px 28px;">'
            . '<span style="display:inline-block;width:34px;height:34px;border-radius:11px;background:#ffffff;color:#1d4ed8;font-weight:800;font-size:20px;line-height:34px;text-align:center;vertical-align:middle;margin-right:10px;">B</span>'
            . '<span style="color:#ffffff;font-size:20px;font-weight:800;letter-spacing:-0.02em;vertical-align:middle;">ByDerr</span>'
            . '</td></tr>'
            . '<tr><td style="padding:30px 28px 8px;">'
            . '<h1 style="margin:0 0 12px;font-size:22px;line-height:1.3;color:#0f172a;">' . $safe_title . '</h1>'
            . '<p style="margin:0;font-size:15px;line-height:1.65;color:#334155;">' . $safe_intro . '</p>'
            . '</td></tr>'
            . '<tr><td style="padding:22px 28px 10px;">'
            . '<a href="' . $safe_link . '" style="display:inline-block;background:#1d4ed8;color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;padding:13px 24px;border-radius:12px;">' . $safe_action . '</a>'
            . '</td></tr>'
            . '<tr><td style="padding:8px 28px 30px;">'
            . '<p style="margin:0;font-size:13px;line-height:1.6;color:#64748b;">' . $safe_outro . '</p>'
            . '<p style="margin:16px 0 0;font-size:12px;line-height:1.5;color:#94a3b8;word-break:break-all;">'
            . html_escape($fallback) . '<br><a href="' . $safe_link . '" style="color:#1d4ed8;">' . $safe_link . '</a></p>'
            . '</td></tr>'
            . '</table>'
            . '<p style="max-width:520px;margin:16px auto 0;font-size:11px;color:#94a3b8;text-align:center;">' . html_escape($automatic) . '</p>'
            . '</td></tr></table></body></html>';
    }

    private function log_token($email, $purpose, $token, $ttl_seconds)
    {
        $line = sprintf(
            "[%s] to=%s purpose=%s expires_in=%ss token=%s\n",
            gmdate('c'),
            (string) $email,
            (string) $purpose,
            (int) $ttl_seconds,
            (string) $token
        );
        $path = APPPATH . 'logs/sekitar-mail.log';
        @file_put_contents($path, $line, FILE_APPEND);
        @chmod($path, 0600);

        if (ENVIRONMENT !== 'production') {
            log_message('info', 'Sekitar mail logged for ' . $email . ' (' . $purpose . ').');
        }
    }
}
