<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pages extends CI_Controller
{
    private $web_name;
    private $admin_user;

    public function __construct()
    {
        parent::__construct();
        $this->load->library('property_store');
        $this->web_name = $this->property_store->web_name('ByDerr');
        $this->load->library('admin_identity');
        $this->admin_user = $this->admin_identity->current_user();
    }

    public function features()
    {
        if (!$this->redirect_if_public_landing_disabled()) {
            return;
        }
        $lang = $this->landing_language();
        $this->render_page(
            'features',
            $lang === 'id'
                ? 'Fitur Aplikasi Usaha, UMKM, Ojek, Warung & Kasir Gratis'
                : 'Features — Business, UMKM, Ride, Stall & Free POS App',
            array('lang' => $lang)
        );
    }

    public function about()
    {
        if (!$this->redirect_if_public_landing_disabled()) {
            return;
        }
        $lang = $this->landing_language();
        $this->render_page('about', $lang === 'id' ? 'Tentang ByDerr' : 'About ByDerr', array('lang' => $lang));
    }

    public function contact()
    {
        if (!$this->redirect_if_public_landing_disabled()) {
            return;
        }
        $this->load->helper('form');
        $this->load->model('sek_contact_model');
        $sent = (string) $this->session->flashdata('contact_sent') === '1';
        $error = NULL;
        $old = array('name' => '', 'email' => '', 'subject' => '', 'message' => '');
        $turnstile_secret = trim((string) getenv('TURNSTILE_SECRET'));
        $captcha_question = NULL;
        $lang = $this->landing_language();

        if (strtoupper((string) $this->input->method(TRUE)) === 'POST') {
            $old['name'] = trim((string) $this->input->post('name', TRUE));
            $old['email'] = trim((string) $this->input->post('email', TRUE));
            $old['subject'] = trim((string) $this->input->post('subject', TRUE));
            $old['message'] = trim((string) $this->input->post('message'));

            // Honeypot: real users never see or fill this field.
            if (trim((string) $this->input->post('website')) !== '') {
                $this->session->set_flashdata('contact_sent', '1');
                redirect('/contact', 'location', 303);
                return;
            }

            if ($old['name'] === '' || mb_strlen($old['name']) > 120) {
                $error = $lang === 'id' ? 'Nama wajib diisi (maksimal 120 karakter).' : 'Name is required (max 120 characters).';
            } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 190) {
                $error = $lang === 'id' ? 'Email tidak valid.' : 'Invalid email.';
            } elseif ($old['subject'] === '' || mb_strlen($old['subject']) > 190) {
                $error = $lang === 'id' ? 'Subjek wajib diisi (maksimal 190 karakter).' : 'Subject is required (max 190 characters).';
            } elseif (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 5000) {
                $error = $lang === 'id' ? 'Pesan minimal 10 dan maksimal 5.000 karakter.' : 'Message must be 10 to 5,000 characters.';
            }

            $ip = (string) $this->input->ip_address();
            $forwarded = isset($_SERVER['HTTP_CF_CONNECTING_IP'])
                ? trim((string) $_SERVER['HTTP_CF_CONNECTING_IP']) : '';
            if ($forwarded !== '' && filter_var($forwarded, FILTER_VALIDATE_IP)) {
                $ip = $forwarded;
            }
            if ($error === NULL && $this->sek_contact_model->recent_count_by_ip($ip, 10) >= 3) {
                $error = $lang === 'id' ? 'Terlalu banyak pesan dari jaringan ini. Coba lagi beberapa menit lagi.' : 'Too many messages from this network. Try again in a few minutes.';
            }
            if ($error === NULL && $turnstile_secret !== '') {
                if (!$this->verify_turnstile($ip)) {
                    $error = $lang === 'id' ? 'Verifikasi keamanan gagal. Muat ulang halaman lalu coba lagi.' : 'Security verification failed. Reload the page and try again.';
                }
            } elseif ($error === NULL && !$this->check_contact_captcha()) {
                $error = $lang === 'id' ? 'Jawaban verifikasi salah atau sudah kedaluwarsa. Coba lagi.' : 'The verification answer is wrong or expired. Try again.';
            }

            if ($error === NULL) {
                $this->sek_contact_model->create(array(
                    'name' => $old['name'],
                    'email' => $old['email'],
                    'subject' => $old['subject'],
                    'message' => $old['message'],
                    'ip_address' => $ip,
                    'user_agent' => (string) $this->input->user_agent(),
                ));
                $this->session->set_flashdata('contact_sent', '1');
                redirect('/contact', 'location', 303);
                return;
            }
        }

        if ($turnstile_secret === '' && !$sent) {
            $captcha_question = $this->issue_contact_captcha();
        }

        $this->render_page('contact', $lang === 'id' ? 'Kontak' : 'Contact', array(
            'lang' => $lang,
            'contact_sent' => $sent,
            'contact_error' => $error,
            'contact_old' => $old,
            'contact_captcha_question' => $captcha_question,
            'turnstile_site_key' => trim((string) getenv('TURNSTILE_SITE_KEY')),
        ));
    }

    /** Builds a slide-puzzle captcha: a random background with a hole and the
     * matching piece, generated server-side as PNG data URIs (no GD needed). */
    private function issue_contact_captcha()
    {
        $w = 300;
        $h = 140;
        $size = 52;
        $knob = 9;
        $seed = random_int(1, 2000000000);
        $target = random_int(45, $w - $size - $knob - 8);
        $piece_y = random_int(16, $h - $size - 12);

        mt_srand($seed);
        $circles = array();
        for ($i = 0; $i < 7; $i++) {
            $circles[] = array(
                mt_rand(0, $w), mt_rand(0, $h), mt_rand(18, 55),
                mt_rand(-35, 35), mt_rand(-30, 30), mt_rand(-20, 45),
            );
        }

        $color = function ($x, $y) use ($w, $h, $circles) {
            $r = 18 + (int) (26 * (1 - $y / $h));
            $g = 62 + (int) (46 * ($x / $w));
            $b = 148 + (int) (70 * (1 - $y / $h));
            foreach ($circles as $c) {
                $dx = $x - $c[0];
                $dy = $y - $c[1];
                $d = sqrt($dx * $dx + $dy * $dy);
                if ($d < $c[2]) {
                    $fade = 1 - ($d / $c[2]);
                    $r += (int) ($c[3] * $fade);
                    $g += (int) ($c[4] * $fade);
                    $b += (int) ($c[5] * $fade);
                }
            }
            if ((($x + $y) % 46) < 2) {
                $r += 16;
                $g += 22;
                $b += 28;
            }
            return array(
                max(0, min(255, $r)),
                max(0, min(255, $g)),
                max(0, min(255, $b)),
            );
        };

        $inside = function ($x, $y) use ($target, $piece_y, $size, $knob) {
            if ($x >= $target && $x < $target + $size && $y >= $piece_y && $y < $piece_y + $size) {
                return TRUE;
            }
            $cx = $target + $size;
            $cy = $piece_y + ($size / 2);
            $dx = $x - $cx;
            $dy = $y - $cy;
            return ($dx * $dx + $dy * $dy) <= ($knob * $knob);
        };

        // Background: draw the base image and a dark hole where the piece fits.
        $bg = '';
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                [$r, $g, $b] = $color($x, $y);
                if ($inside($x, $y)) {
                    $edge = !$inside($x + 2, $y) || !$inside($x - 2, $y)
                        || !$inside($x, $y + 2) || !$inside($x, $y - 2);
                    if ($edge) {
                        $r = 210; $g = 230; $b = 255;
                    } else {
                        $r = 7; $g = 14; $b = 36;
                    }
                }
                $bg .= chr($r) . chr($g) . chr($b) . chr(255);
            }
        }

        // Piece: crop of the same background, masked to the puzzle shape.
        $piece_w = $size + $knob + 1;
        $piece_h = $size;
        $piece = '';
        for ($y = 0; $y < $piece_h; $y++) {
            for ($x = 0; $x < $piece_w; $x++) {
                $sx = $target + $x;
                $sy = $piece_y + $y;
                if (!$inside($sx, $sy)) {
                    $piece .= chr(0) . chr(0) . chr(0) . chr(0);
                    continue;
                }
                [$r, $g, $b] = $color($sx, $sy);
                $piece .= chr($r) . chr($g) . chr($b) . chr(255);
            }
        }

        $this->session->set_userdata('contact_captcha', array(
            'target' => $target,
            'issued_at' => time(),
        ));

        return array(
            'background' => 'data:image/png;base64,' . base64_encode($this->captcha_png($w, $h, $bg)),
            'piece' => 'data:image/png;base64,' . base64_encode($this->captcha_png($piece_w, $piece_h, $piece)),
            'width' => $w,
            'height' => $h,
            'piece_width' => $piece_w,
            'piece_height' => $piece_h,
            'piece_y' => $piece_y,
        );
    }

    /** One-time check: the piece must sit within a few pixels of the hole. */
    private function check_contact_captcha()
    {
        $data = $this->session->userdata('contact_captcha');
        $this->session->unset_userdata('contact_captcha');
        if (!is_array($data) || !isset($data['target'], $data['issued_at'])) {
            return FALSE;
        }
        $age = time() - (int) $data['issued_at'];
        if ($age < 1 || $age > 1800) {
            return FALSE;
        }
        $given = $this->input->post('captcha_x');
        if (!is_numeric($given)) {
            return FALSE;
        }
        return abs(((int) $given) - (int) $data['target']) <= 7;
    }

    /** Minimal RGBA PNG encoder (truecolor + alpha, filter 0). */
    private function captcha_png($width, $height, $pixels)
    {
        $raw = '';
        $stride = $width * 4;
        for ($y = 0; $y < $height; $y++) {
            $raw .= "\0" . substr($pixels, $y * $stride, $stride);
        }
        return "\x89PNG\r\n\x1a\n"
            . $this->png_chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 6, 0, 0, 0))
            . $this->png_chunk('IDAT', gzcompress($raw, 6))
            . $this->png_chunk('IEND', '');
    }

    private function png_chunk($type, $data)
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }

    /** Verifies Cloudflare Turnstile when configured; the honeypot and rate
     * limit still protect the form when Turnstile keys are absent. */
    private function verify_turnstile($ip)
    {
        $secret = trim((string) getenv('TURNSTILE_SECRET'));
        if ($secret === '') {
            return TRUE;
        }
        $token = trim((string) $this->input->post('cf-turnstile-response'));
        if ($token === '') {
            return FALSE;
        }
        $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        curl_setopt_array($ch, array(
            CURLOPT_POST => TRUE,
            CURLOPT_POSTFIELDS => http_build_query(array(
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $ip,
            )),
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_TIMEOUT => 10,
        ));
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($status !== 200 || !is_string($body)) {
            return FALSE;
        }
        $data = json_decode($body, TRUE);
        return is_array($data) && !empty($data['success']);
    }

    /** XML sitemap for Google and other search engines. */
    public function sitemap()
    {
        $base = rtrim((string) $this->config->base_url(), '/');
        $lastmod = gmdate('Y-m-d');
        $pages = array(
            array('loc' => $base . '/', 'priority' => '1.0', 'freq' => 'weekly'),
            array('loc' => $base . '/features', 'priority' => '0.8', 'freq' => 'monthly'),
            array('loc' => $base . '/about', 'priority' => '0.7', 'freq' => 'monthly'),
            array('loc' => $base . '/contact', 'priority' => '0.7', 'freq' => 'monthly'),
            array('loc' => $base . '/privacy', 'priority' => '0.5', 'freq' => 'yearly'),
            array('loc' => $base . '/cookies', 'priority' => '0.4', 'freq' => 'yearly'),
            array('loc' => $base . '/linux', 'priority' => '0.6', 'freq' => 'monthly'),
            array('loc' => $base . '/terms', 'priority' => '0.5', 'freq' => 'yearly'),
            array('loc' => $base . '/refund', 'priority' => '0.4', 'freq' => 'yearly'),
            array('loc' => $base . '/product-policy', 'priority' => '0.4', 'freq' => 'yearly'),
            array('loc' => $base . '/safety', 'priority' => '0.6', 'freq' => 'monthly'),
            array('loc' => $base . '/developers', 'priority' => '0.7', 'freq' => 'monthly'),
        );
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($pages as $page) {
            $xml .= '  <url><loc>' . html_escape($page['loc']) . '</loc>'
                . '<lastmod>' . $lastmod . '</lastmod>'
                . '<changefreq>' . $page['freq'] . '</changefreq>'
                . '<priority>' . $page['priority'] . '</priority></url>' . "\n";
        }
        $xml .= '</urlset>';
        $this->output->set_content_type('application/xml')
            ->set_output($xml);
    }

    private function redirect_if_public_landing_disabled()
    {
        $this->load->library('property_store');
        if ($this->property_store->landing_page_enabled()) {
            return TRUE;
        }
        redirect('/admin', 'location', 303);
        return FALSE;
    }

    /**
     * Target of the verification email link. Consumes the single-use token and
     * shows a small confirmation page; the app unlocks once /me reports
     * email_verified (it refreshes when the app returns to the foreground).
     */
    public function verify_email()
    {
        $this->load->model('sek_user_model');
        $token = trim((string) $this->input->get('token'));
        $state = 'invalid';
        if ($token !== '') {
            $user_id = $this->sek_user_model->consume_token('verify_email', $token);
            if ($user_id !== NULL) {
                $this->sek_user_model->mark_email_verified($user_id);
                $state = 'verified';
            }
        }
        $lang = $this->page_language();
        $this->render_page('verify_email', $lang === 'id' ? 'Verifikasi email' : 'Verify email', array(
            'verify_state' => $state,
            'lang' => $lang,
        ));
    }

    /** Target of the password reset email link. */
    public function reset_password()
    {
        $token = trim((string) $this->input->get('token'));
        $lang = $this->page_language();
        $this->render_page('reset_password', $lang === 'id' ? 'Atur ulang password' : 'Reset password', array(
            'reset_token' => $token,
            'lang' => $lang,
        ));
    }

    /** Public landing page for a shared live stream link (/live/{id}). */
    public function live($live_id = 0)
    {
        $row = $this->db->select('l.live_id, l.title, l.status, l.description, l.scheduled_at, '
                . 'a.display_name, a.handle, a.avatar_media_id')
            ->from('sek_live l')
            ->join('sek_account a', 'a.account_id = l.host_account_id', 'left')
            ->where('l.live_id', (int) $live_id)
            ->limit(1)
            ->get()
            ->row_array();
        $live = is_array($row) ? array(
            'live_id' => (int) $row['live_id'],
            'title' => (string) ($row['title'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'host_name' => (string) ($row['display_name'] ?? ''),
            'host_handle' => (string) ($row['handle'] ?? ''),
            'host_avatar_media_id' => !empty($row['avatar_media_id'])
                ? (int) $row['avatar_media_id'] : NULL,
        ) : NULL;
        $lang = $this->page_language();
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
        $this->render_page('live', $live !== NULL ? $live['title'] : ($lang === 'id' ? 'Live tidak ditemukan' : 'Live not found'), array(
            'live' => $live,
            'lang' => $lang,
        ));
    }

    public function privacy()
    {
        $lang = $this->landing_language();
        $this->render_page('privacy', $lang === 'id' ? 'Kebijakan Privasi' : 'Privacy Policy', array('lang' => $lang));
    }

    public function cookies()
    {
        $lang = $this->landing_language();
        $this->render_page('cookies', $lang === 'id' ? 'Kebijakan Cookie' : 'Cookie Policy', array('lang' => $lang));
    }

    public function linux()
    {
        $lang = $this->landing_language();
        $this->render_page('linux', $lang === 'id' ? 'Unduh ByDerr untuk Linux' : 'Download ByDerr for Linux', array('lang' => $lang));
    }

    public function terms()
    {
        $lang = $this->landing_language();
        $this->render_page('terms', $lang === 'id' ? 'Syarat & Ketentuan' : 'Terms of Service', array('lang' => $lang));
    }

    public function refund()
    {
        $lang = $this->landing_language();
        $this->render_page('refund', $lang === 'id' ? 'Kebijakan Pengembalian Dana' : 'Refund Policy', array('lang' => $lang));
    }

    public function product_policy()
    {
        $lang = $this->landing_language();
        $this->render_page('product_policy', $lang === 'id' ? 'Kebijakan Produk' : 'Product Policy', array('lang' => $lang));
    }

    public function safety()
    {
        if (!$this->redirect_if_public_landing_disabled()) {
            return;
        }
        $lang = $this->landing_language();
        $this->render_page('safety', $lang === 'id' ? 'Keselamatan & Transaksi Aman' : 'Safety & Safe Transactions', array('lang' => $lang));
    }

    public function developers()
    {
        if (!$this->redirect_if_public_landing_disabled()) {
            return;
        }
        $lang = $this->landing_language();
        $this->render_page('developers', $lang === 'id' ? 'Dokumentasi API & Webhook' : 'API & Webhook Docs', array('lang' => $lang));
    }

    /** Public QR self-order menu page (/order/{token}). */
    public function self_order($token = '')
    {
        if (!$this->redirect_if_public_landing_disabled()) {
            return;
        }
        $token = preg_replace('/[^A-Za-z0-9]/', '', (string) $token);
        $lang = $this->landing_language();
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
        $this->render_page('self_order', $lang === 'id' ? 'Pesan Menu' : 'Order Menu', array(
            'lang' => $lang,
            'order_token' => $token,
        ));
    }

    /** Public shareable live trip status page (/trip/{token}). */
    public function trip($token = '')
    {
        if (!$this->redirect_if_public_landing_disabled()) {
            return;
        }
        $token = preg_replace('/[^a-f0-9]/', '', strtolower((string) $token));
        $lang = $this->landing_language();
        $this->output->set_header('X-Robots-Tag: noindex, nofollow');
        $this->render_page('trip', $lang === 'id' ? 'Lacak Perjalanan' : 'Trip Tracker', array(
            'lang' => $lang,
            'trip_token' => $token,
        ));
    }

    public function login()
    {
        header('Location: /login', TRUE, 303);
        exit;
    }

    public function admin()
    {
        $this->output->set_status_header(200);
        $this->output->set_output('');
    }

    /** ?lang=id|en override, otherwise Indonesian browsers get Indonesian and everything else English. */
    private function landing_language()
    {
        $query = strtolower(trim((string) $this->input->get('lang')));
        if ($query === 'id' || $query === 'en') {
            return $query;
        }
        $accept = strtolower((string) $this->input->server('HTTP_ACCEPT_LANGUAGE'));
        if ($accept === '') {
            return 'en';
        }
        $first = trim(explode(',', $accept)[0]);
        $tag = trim(explode(';', $first)[0]);
        if ($tag === 'id' || $tag === 'in' || strpos($tag, 'id-') === 0 || strpos($tag, 'in-') === 0) {
            return 'id';
        }
        return 'en';
    }

    /** ?lang= in email links wins; otherwise follow the browser language. */
    private function page_language()
    {
        $lang = strtolower(trim((string) $this->input->get('lang')));
        if ($lang === 'id' || $lang === 'en') {
            return $lang;
        }
        return $this->landing_language();
    }

    private function render_page($page, $page_title, $extra = array())
    {
        $base = rtrim((string) $this->config->base_url(), '/');
        $paths = array(
            'home' => '/',
            'features' => '/features',
            'about' => '/about',
            'contact' => '/contact',
            'privacy' => '/privacy',
            'cookies' => '/cookies',
            'linux' => '/linux',
            'terms' => '/terms',
            'refund' => '/refund',
            'product_policy' => '/product-policy',
            'safety' => '/safety',
            'developers' => '/developers',
        );
        $descriptions = array(
            'home' => 'ByDerr adalah aplikasi serba ada untuk chat, panggilan suara & video, peta usaha, order, kasir gratis, dan kelola bisnis UMKM: stok, multi-outlet, staf, laporan, faktur pajak, live shopping, dan verifikasi identitas.',
            'features' => 'Fitur ByDerr: chat & panggilan pengganti WhatsApp, kasir gratis offline, multi-outlet, stok, booking, loyalitas, peta usaha, order kurir, laporan, faktur pajak, live shopping, dan E2EE.',
            'about' => 'Kenali ByDerr, aplikasi usaha dan UMKM untuk warung, ojek, kurir, dan jasa dengan kasir gratis, peta bisnis sekitar, dan transaksi aman.',
            'contact' => 'Hubungi tim ByDerr untuk pertanyaan, masukan, atau bantuan. Kirim pesan lewat formulir kontak resmi.',
            'privacy' => 'Kebijakan privasi ByDerr: data yang dikumpulkan, tujuan pemrosesan, masa simpan, dan hak pengguna.',
            'cookies' => 'Kebijakan cookie ByDerr: cookie esensial, preferensi, analitik, dan cookie iklan Google AdSense.',
            'linux' => 'Unduh ByDerr untuk Linux (x64) beserta cara instalasi dan dependensi yang dibutuhkan.',
            'terms' => 'Syarat dan ketentuan penggunaan aplikasi ByDerr.',
            'refund' => 'Kebijakan pengembalian dana ByDerr untuk layanan dan order.',
            'product_policy' => 'Kebijakan produk dan layanan ByDerr.',
            'safety' => 'Panduan transaksi aman ByDerr: verifikasi, pembayaran, waspada penipuan, SOS, dan cara melapor.',
            'developers' => 'Dokumentasi API publik ByDerr untuk webhook dan integrasi bisnis: autentikasi, manajemen webhook, event, signature HMAC-SHA256, retry, dan contoh kode.',
        );
        $keywords = array(
            'home' => 'aplikasi usaha, aplikasi UMKM, aplikasi ojek, aplikasi warung, aplikasi kasir gratis, aplikasi kasir offline, aplikasi chat panggilan video, pengganti WhatsApp, aplikasi kurir, aplikasi driver, peta UMKM, live shopping',
            'features' => 'fitur aplikasi usaha, fitur UMKM, aplikasi kasir gratis, struk thermal, laporan penjualan UMKM, faktur pajak, multi-outlet, booking, loyalitas, aplikasi ojek, aplikasi warung, live shopping',
            'about' => 'tentang ByDerr, aplikasi usaha, aplikasi UMKM, aplikasi ojek, aplikasi warung, kasir gratis',
            'developers' => 'API ByDerr, dokumentasi API, webhook, integrasi bisnis, developer, HMAC signature, OpenAPI',
        );
        $descriptions_en = array(
            'home' => 'ByDerr is an all-in-one app for chat, voice & video calls, local business maps, ordering, free cashier, and UMKM business management: stock, multi-outlet, staff, reports, tax invoices, live shopping, and identity verification.',
            'features' => 'ByDerr features: chat & calls as a WhatsApp replacement, free offline cashier, multi-outlet, stock, booking, loyalty, business maps, courier orders, reports, tax invoices, live shopping, and E2EE.',
            'about' => 'Meet ByDerr, a business and UMKM app for stalls, rides, couriers, and services with a free cashier, nearby business map, and safe transactions.',
            'contact' => 'Contact the ByDerr team for questions, feedback, or support. Send a message through the official contact form.',
            'privacy' => 'ByDerr privacy policy: data we collect, purposes of processing, retention periods, and user rights.',
            'cookies' => 'ByDerr cookie policy: essential cookies, preferences, analytics, and Google AdSense advertising cookies.',
            'linux' => 'Download ByDerr for Linux (x64) with installation steps and required dependencies.',
            'terms' => 'Terms and conditions for using the ByDerr app.',
            'refund' => 'ByDerr refund policy for services and orders.',
            'product_policy' => 'ByDerr product and service policy.',
            'safety' => 'ByDerr safe transaction guide: verification, payments, scam warnings, SOS, and how to report.',
            'developers' => 'ByDerr public API documentation for business webhooks and integrations: authentication, webhook management, events, HMAC-SHA256 signatures, retries, and code samples.',
        );
        $keywords_en = array(
            'home' => 'business app, UMKM app, ride hailing app, online stall, free cashier app, offline POS, chat and video call app, WhatsApp alternative, courier app, driver app, local business map, live shopping',
            'features' => 'business app features, UMKM features, free cashier, thermal receipts, UMKM sales reports, tax invoices, multi-outlet, booking, loyalty, ride hailing, online stall, live shopping',
            'about' => 'about ByDerr, business app, UMKM app, ride hailing, online stall, free cashier',
            'developers' => 'ByDerr API, API docs, webhooks, business integration, developers, HMAC signature, OpenAPI',
        );
        $lang = isset($extra['lang']) && $extra['lang'] === 'id' ? 'id' : (isset($extra['lang']) && $extra['lang'] === 'en' ? 'en' : $this->landing_language());
        $use_en = $lang === 'en';
        $view = $page;
        if ($use_en && is_file(APPPATH . 'views/pages/' . $page . '_en.php')) {
            $view = $page . '_en';
        }
        $page_desc = $use_en && isset($descriptions_en[$page]) ? $descriptions_en[$page] : (isset($descriptions[$page]) ? $descriptions[$page] : $descriptions['home']);
        $page_keywords = $use_en && isset($keywords_en[$page]) ? $keywords_en[$page] : (isset($keywords[$page]) ? $keywords[$page] : '');
        $data = array(
            'web_name' => $this->web_name,
            'page_title' => $page_title,
            'current_page' => $page,
            'admin_user' => $this->admin_user,
            'lang' => $lang,
            'page_description' => $page_desc,
            'page_keywords' => $page_keywords,
            'page_canonical' => $base . (isset($paths[$page]) ? $paths[$page] : '/'),
            'page_image' => $base . '/assets/brand_app_icon.png?v=2',
            'page_robots' => isset($paths[$page]) ? 'index,follow' : 'noindex,nofollow',
        );
        if (is_array($extra)) {
            $data = array_merge($data, $extra);
        }

        $this->cache_public_page(300);
        $this->output->set_header('Vary: Accept-Language');
        $this->load->view('pages/header', $data);
        $this->load->view('pages/' . $view, $data);
        $this->load->view('pages/footer', $data);
    }

    private function cache_public_page($seconds = 300)
    {
        $seconds = max(60, (int) $seconds);
        $this->output->set_header('Cache-Control: public, max-age=' . $seconds . ', stale-while-revalidate=60');
        $this->output->set_header('Pragma: public');
        $this->output->set_header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $seconds) . ' GMT');
    }
}
