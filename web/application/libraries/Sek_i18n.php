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
        'Live dimulai' => 'Live started',
        'Waktunya mulai live' => 'Time to go live',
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

    /** Common API error messages => English (other languages fall back to English). */
    private $errors = array(
        'Akun tidak ditemukan.' => 'Account not found.',
        'Panggilan tidak ditemukan.' => 'Call not found.',
        'Order tidak ditemukan.' => 'Order not found.',
        'lat/lng tidak valid.' => 'Invalid lat/lng.',
        'Percakapan tidak ditemukan.' => 'Conversation not found.',
        'Order belum disetujui.' => 'Order is not approved yet.',
        'Harga tidak valid.' => 'Invalid price.',
        'Anda tidak memiliki akses ke akun ini.' => 'You do not have access to this account.',
        'Titik awal/tujuan tidak valid.' => 'Invalid start/destination point.',
        'Area tidak ditemukan.' => 'Area not found.',
        'visibility harus public, nearby, atau contacts.' => 'visibility must be public, nearby, or contacts.',
        'status harus paid atau unpaid.' => 'status must be paid or unpaid.',
        'promo_text maksimal 80 karakter.' => 'promo_text must be at most 80 characters.',
        'media_ids berisi media yang tidak valid.' => 'media_ids contains invalid media.',
        'items wajib (1–20 item).' => 'items is required (1–20 items).',
        'account_id wajib diisi.' => 'account_id is required.',
        'Ulasan maksimal 500 karakter.' => 'Review must be at most 500 characters.',
        'Tidak berhak melihat pembayaran ini.' => 'You are not allowed to view this payment.',
        'Terlalu banyak permintaan. Coba lagi nanti.' => 'Too many requests. Please try again later.',
        'Terlalu banyak percobaan. Coba lagi nanti.' => 'Too many attempts. Please try again later.',
        'Terlalu banyak laporan hari ini.' => 'Too many reports today.',
        'Tawaran ini untuk jenis kendaraan lain.' => 'This offer is for another vehicle type.',
        'Rating harus 1–5.' => 'Rating must be 1–5.',
        'Query lat/lng wajib dan valid.' => 'lat/lng query is required and must be valid.',
        'Post memerlukan caption atau media.' => 'A post needs a caption or media.',
        'Pesan tidak ditemukan.' => 'Message not found.',
        'Persetujuan lokasi belum diberikan.' => 'Location consent has not been granted.',
        'Pengguna tidak ditemukan.' => 'User not found.',
        'Panggilan ini tidak lagi berdering.' => 'This call is no longer ringing.',
        'Order belum selesai.' => 'Order is not completed yet.',
        'Order belum dapat dibayar.' => 'Order cannot be paid yet.',
        'Media tidak ditemukan.' => 'Media not found.',
        'Maksimal 5 media per post.' => 'At most 5 media per post.',
        'Komentar tidak ditemukan.' => 'Comment not found.',
        'Isi pesan 1–4000 karakter.' => 'Message must be 1–4000 characters.',
        'Harga order belum ada.' => 'Order price is not set yet.',
        'Hanya pemesan yang dapat menilai.' => 'Only the requester can rate.',
        'Hanya pemesan yang dapat membayar.' => 'Only the requester can pay.',
        'Hanya owner atau manager yang dapat mengubah katalog.' => 'Only the owner or manager can edit the catalog.',
        'Hanya driver order ini yang dapat menandai pembayaran.' => 'Only this order\'s driver can mark the payment.',
        'Duitku merchant code/API key belum diatur.' => 'Duitku merchant code/API key is not configured.',
        'Data rekening tidak valid.' => 'Invalid bank account data.',
        'Caption maksimal 2200 karakter.' => 'Caption must be at most 2200 characters.',
        'Bank/e-wallet tidak valid.' => 'Invalid bank/e-wallet.',
        'Alias maksimal 80 karakter.' => 'Alias must be at most 80 characters.',
        'Alasan maksimal 255 karakter.' => 'Reason must be at most 255 characters.',
        'Akun ini diblokir.' => 'This account is blocked.',
        'Akun driver tidak valid.' => 'Invalid driver account.',
        'Data tidak valid.' => 'Invalid data.',
        'Validasi gagal.' => 'Validation failed.',
        'Tipe file tidak didukung.' => 'File type is not supported.',
        'Ukuran file terlalu besar.' => 'File is too large.',
        'Upload tidak valid.' => 'Invalid upload.',
        'Pengguna tidak memiliki izin.' => 'You do not have permission.',
        'Tidak ditemukan.' => 'Not found.',
        'Wajib diisi.' => 'Required.',
        'Pilihan tidak valid.' => 'Invalid option.',
        'Nilai tidak valid.' => 'Invalid value.',
        'Format tidak valid.' => 'Invalid format.',
        'Format email tidak valid.' => 'Invalid email format.',
        'Data registrasi tidak valid.' => 'Invalid registration data.',
        'Email atau kata sandi salah.' => 'Incorrect email or password.',
        'Email sudah terdaftar.' => 'Email is already registered.',
        'Username sudah digunakan.' => 'Username is already taken.',
        'Kode verifikasi tidak valid.' => 'Invalid verification code.',
        'Permintaan tidak valid.' => 'Invalid request.',
        'Metode tidak didukung.' => 'Method not allowed.',
        'Terlalu banyak permintaan.' => 'Too many requests.',
        'Username sudah dipakai.' => 'Username is already taken.',
        'Registrasi gagal. Email atau handle mungkin sudah dipakai.' => 'Registration failed. Email or handle may already be in use.',
        'Data login tidak valid.' => 'Invalid login data.',
        'Data masuk tidak valid.' => 'Invalid login data.',
        'Terlalu banyak percobaan login. Coba lagi nanti.' => 'Too many login attempts. Please try again later.',
        'Email atau password salah.' => 'Incorrect email or password.',
        'Akun tidak aktif.' => 'Account is inactive.',
        'Data refresh tidak valid.' => 'Invalid refresh data.',
        'Terlalu banyak refresh token.' => 'Too many refresh tokens.',
        'Refresh token tidak valid atau sudah berakhir.' => 'Refresh token is invalid or expired.',
        'Token wajib diisi.' => 'Token is required.',
        'Token verifikasi tidak valid atau sudah berakhir.' => 'Verification token is invalid or expired.',
        'Email tidak valid.' => 'Invalid email.',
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

    /** Translate a known API error message (id => en; other languages use en). */
    public function error_message($lang, $message)
    {
        if ($this->target($lang) === 'id') {
            return (string) $message;
        }
        $key = trim((string) $message);
        if (isset($this->errors[$key])) {
            return $this->errors[$key];
        }
        if (preg_match('/^Minimal (\d+) karakter\.$/u', $key, $m)) {
            return 'Minimum ' . $m[1] . ' characters.';
        }
        if (preg_match('/^Maksimal (\d+) karakter\.$/u', $key, $m)) {
            return 'Maximum ' . $m[1] . ' characters.';
        }
        if (preg_match('/^Minimal (\d+)\.$/u', $key, $m)) {
            return 'Minimum ' . $m[1] . '.';
        }
        if (preg_match('/^Maksimal (\d+)\.$/u', $key, $m)) {
            return 'Maximum ' . $m[1] . '.';
        }
        return (string) $message;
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
        elseif (preg_match('/^Live (.+) sedang berlangsung\.$/', $body, $m)) {
            $body = 'Live ' . $m[1] . ' is now live.';
        } elseif (preg_match('/^Jadwal live (.+) sudah tiba\. Mulai siaran sekarang\.$/', $body, $m)) {
            $body = 'Scheduled live ' . $m[1] . ' is due. Start broadcasting now.';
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
