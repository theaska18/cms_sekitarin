<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Notification text localisation.
 *
 * The app ships 16 languages but the backend only stores the language the
 * user picked (sek_user.locale). Indonesian and English strings are provided;
 * every other language falls back to English, matching the email behaviour.
 */
class Sek_i18n
{
    private $CI;

    public static $languages = array(
        'id', 'en', 'ms', 'th', 'es', 'zh', 'ar', 'ja', 'ko',
        'hi', 'vi', 'de', 'fr', 'pt', 'nl', 'fil',
    );

    private $titles = array(
        'Order baru' => 'New order',
        'Penawaran baru dari driver' => 'New offer from driver',
        'Order ditolak driver' => 'Order rejected by driver',
        'Order kedaluwarsa' => 'Order expired',
        'Order dibatalkan' => 'Order cancelled',
        'Pembayaran diterima' => 'Payment received',
        'Pembayaran gagal' => 'Payment failed',
        'Panggilan tak terjawab' => 'Missed call',
        'Pengajuan verifikasi diterima' => 'Verification submitted',
        'Identitas terverifikasi' => 'Identity verified',
        'Pengajuan verifikasi ditolak' => 'Verification rejected',
        'Verifikasi identitas ditolak' => 'Identity verification rejected',
        'Verifikasi identitas dicabut' => 'Identity verification revoked',
        'Data verifikasi dihapus' => 'Verification data deleted',
        'Verifikasi bisnis disetujui' => 'Business verification approved',
        'Verifikasi bisnis ditolak' => 'Business verification rejected',
        'Order ditolak' => 'Order rejected',
    );

    private $bodies = array(
        'Identitas Anda sedang diperiksa. Kami akan mengabari hasilnya.'
            => 'Your identity is being reviewed. We will let you know the result.',
        'Identitas Anda telah diverifikasi. Semua akun Anda kini berbadge hijau.'
            => 'Your identity has been verified. All your accounts now show the green badge.',
        'Persetujuan ditarik dan data verifikasi Anda telah dihapus.'
            => 'Consent withdrawn and your verification data has been deleted.',
        'Pengajuan verifikasi ditolak. Periksa kembali data Anda.'
            => 'Your verification was rejected. Please review your data.',
        'Verifikasi identitas Anda dicabut. Hubungi dukungan bila perlu.'
            => 'Your identity verification was revoked. Contact support if needed.',
        'Dokumen atau foto kendaraan tidak sesuai.'
            => 'The vehicle documents or photos do not match.',
        'Foto tidak jelas. Silakan unggah ulang foto e-KTP dan selfie yang lebih terang.'
            => 'The photo is unclear. Upload a brighter identity document photo and selfie.',
        'NIK dan nama tidak cocok dengan e-KTP.'
            => 'The identity number and name do not match the document.',
        'Foto selfie tidak menunjukkan pemilik e-KTP.'
            => 'The selfie does not show the owner of the identity document.',
        'NIK ini sudah terdaftar pada akun lain.'
            => 'This identity number is already registered to another account.',
        'Tidak dijawab dalam 5 menit' => 'Not answered within 5 minutes',
        'Driver tidak dapat menerima order' => 'The driver cannot accept the order',
        'Dibatalkan pemesan' => 'Cancelled by the requester',
        'Mengirim gambar' => 'Sending a photo',
        'Mengirim audio' => 'Sending audio',
        'Membagikan lokasi' => 'Sharing location',
        'Mengirim file' => 'Sending a file',
        'Seseorang' => 'Someone',
    );

    private $social = array(
        'post_like' => array('id' => 'menyukai post anda', 'en' => 'liked your post'),
        'post_comment' => array('id' => 'mengomentari post anda', 'en' => 'commented on your post'),
        'comment_like' => array('id' => 'menyukai komentar anda', 'en' => 'liked your comment'),
        'comment_reply' => array('id' => 'mengomentari komentar anda', 'en' => 'commented on your comment'),
    );

    /** Verification rejection codes => English explanation. */
    private $reasons = array(
        'blurry' => 'The photo is unclear. Upload a brighter document photo and selfie.',
        'mismatch' => 'The identity number and name do not match the document.',
        'not_owner' => 'The selfie does not show the owner of the identity document.',
        'duplicate' => 'This identity number is already registered to another account.',
        'ai_rejected' => 'The documents could not be verified automatically. Review your data and photos, then submit again.',
        'consent_withdrawn' => 'You withdrew consent and your verification data has been deleted.',
        'revoked' => 'Your identity verification was revoked.',
        'vehicle_missing' => 'The vehicle registration and vehicle photo are required.',
        'plate_unreadable' => 'The vehicle plate is not readable in the photo.',
        'selfie_mismatch' => 'The selfie does not match the identity photo.',
        'other' => 'Your verification was rejected. Please review your data.',
    );

    private $order_reasons = array(
        'out_of_stock' => 'The shop is out of stock for this order.',
        'closed' => 'The shop is closed right now.',
        'busy' => 'The shop is too busy to accept the order.',
        'too_far' => 'The delivery address is too far.',
        'timeout' => 'The order was not confirmed within 3 minutes.',
        'other' => 'The shop rejected the order.',
    );

    public function reason($lang, $code)
    {
        $code = trim((string) $code);
        if ($code === '' || !isset($this->reasons[$code])) {
            return NULL;
        }
        return $this->target($lang) === 'id' ? NULL : $this->reasons[$code];
    }

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->database();
    }

    public function from_header($header = NULL)
    {
        if ($header === NULL) {
            $header = (string) $this->CI->input->get_request_header('Accept-Language', TRUE);
            if ($header === '' && isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
                $header = (string) $_SERVER['HTTP_ACCEPT_LANGUAGE'];
            }
        }
        foreach (explode(',', strtolower((string) $header)) as $part) {
            $code = trim(explode(';', $part)[0]);
            $code = str_replace('_', '-', $code);
            $base = explode('-', $code)[0];
            if ($base === 'fil' || $base === 'tl') {
                return 'fil';
            }
            if (in_array($base, self::$languages, TRUE)) {
                return $base;
            }
        }
        return 'en';
    }

    public function normalize($locale)
    {
        $locale = strtolower(trim((string) $locale));
        $base = explode('-', str_replace('_', '-', $locale))[0];
        if ($base === 'tl') {
            $base = 'fil';
        }
        return in_array($base, self::$languages, TRUE) ? $base : NULL;
    }

    public function user_locale($user_id)
    {
        $row = $this->CI->db->select('locale')
            ->where('user_id', (int) $user_id)
            ->limit(1)
            ->get('sek_user')
            ->row_array();
        $locale = is_array($row) ? $this->normalize($row['locale']) : NULL;
        return $locale !== NULL ? $locale : 'id';
    }

    public function set_user_locale($user_id, $locale)
    {
        $locale = $this->normalize($locale);
        if ($locale === NULL || (int) $user_id <= 0) {
            return FALSE;
        }
        $this->CI->db->where('user_id', (int) $user_id)
            ->update('sek_user', array('locale' => $locale));
        return TRUE;
    }

    private function target($lang)
    {
        return $lang === 'id' ? 'id' : 'en';
    }

    public function localize($lang, $type, $title, $body, $data = array())
    {
        if ($this->target($lang) === 'id') {
            return array($title, $body);
        }
        $title = trim((string) $title);
        $body = trim((string) $body);
        if (is_array($data) && isset($data['reject_code'])) {
            $code = (string) $data['reject_code'];
            if ($type === 'order_cancelled' && isset($this->order_reasons[$code])) {
                if ($this->target($lang) !== 'id') {
                    $body = $this->order_reasons[$code];
                }
            } else {
                $reason = $this->reason($lang, $code);
                if ($reason !== NULL) {
                    $body = $reason;
                }
            }
        }
        if (isset($this->titles[$title])) {
            $title = $this->titles[$title];
        }
        if (isset($this->bodies[$body])) {
            $body = $this->bodies[$body];
        } elseif (preg_match('/^Pembayaran order #(\d+) via (.+) berhasil\.$/', $body, $m)) {
            $body = 'Payment for order #' . $m[1] . ' via ' . $m[2] . ' succeeded.';
        } elseif (preg_match('/^Pembayaran order #(\d+) via (.+) gagal\. Silakan coba lagi\.$/', $body, $m)) {
            $body = 'Payment for order #' . $m[1] . ' via ' . $m[2] . ' failed. Please try again.';
        } elseif (preg_match('/^Akun bisnis (.+) kini berbadge hijau\.$/', $body, $m)) {
            $body = 'Business account ' . $m[1] . ' now shows the green badge.';
        }
        if (in_array($type, array('post_like', 'post_comment', 'comment_like', 'comment_reply'), TRUE)
            && strpos($body, 'Post anda: ') === 0) {
            $body = 'Your post: ' . substr($body, strlen('Post anda: '));
        }
        return array($title, $body);
    }

    public function aggregated_title($lang, $type, $actors)
    {
        $actors = array_values(array_filter(array_map('strval', (array) $actors)));
        if (!$actors || !isset($this->social[$type])) {
            return NULL;
        }
        $count = count($actors);
        $first = $actors[0];
        $others = $count - 1;
        if ($this->target($lang) === 'id') {
            $action = $this->social[$type]['id'];
            return $others > 0
                ? $first . ' dan ' . $others . ' lainnya ' . $action
                : $first . ' ' . $action;
        }
        $action = $this->social[$type]['en'];
        return $others > 0
            ? $first . ' and ' . $others . ' others ' . $action
            : $first . ' ' . $action;
    }
}
