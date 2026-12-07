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
        $this->web_name = $this->property_store->web_name('CMSNivo');
        $this->load->library('admin_identity');
        $this->admin_user = $this->admin_identity->current_user();
    }

    public function features()
    {
        if (!$this->redirect_if_public_landing_disabled()) {
            return;
        }
        $this->render_page('features', 'Features');
    }

    public function about()
    {
        if (!$this->redirect_if_public_landing_disabled()) {
            return;
        }
        $this->render_page('about', 'About');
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
                $error = 'Nama wajib diisi (maksimal 120 karakter).';
            } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 190) {
                $error = 'Email tidak valid.';
            } elseif ($old['subject'] === '' || mb_strlen($old['subject']) > 190) {
                $error = 'Subjek wajib diisi (maksimal 190 karakter).';
            } elseif (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 5000) {
                $error = 'Pesan minimal 10 dan maksimal 5.000 karakter.';
            }

            $ip = (string) $this->input->ip_address();
            $forwarded = isset($_SERVER['HTTP_CF_CONNECTING_IP'])
                ? trim((string) $_SERVER['HTTP_CF_CONNECTING_IP']) : '';
            if ($forwarded !== '' && filter_var($forwarded, FILTER_VALIDATE_IP)) {
                $ip = $forwarded;
            }
            if ($error === NULL && $this->sek_contact_model->recent_count_by_ip($ip, 10) >= 3) {
                $error = 'Terlalu banyak pesan dari jaringan ini. Coba lagi beberapa menit lagi.';
            }
            if ($error === NULL && $turnstile_secret !== '') {
                if (!$this->verify_turnstile($ip)) {
                    $error = 'Verifikasi keamanan gagal. Muat ulang halaman lalu coba lagi.';
                }
            } elseif ($error === NULL && !$this->check_contact_captcha()) {
                $error = 'Jawaban verifikasi salah atau sudah kedaluwarsa. Coba lagi.';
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

        $this->render_page('contact', 'Contact', array(
            'contact_sent' => $sent,
            'contact_error' => $error,
            'contact_old' => $old,
            'contact_captcha_question' => $captcha_question,
            'turnstile_site_key' => trim((string) getenv('TURNSTILE_SITE_KEY')),
        ));
    }

    /** Simple arithmetic challenge stored server-side in the session. */
    private function issue_contact_captcha()
    {
        $a = random_int(2, 9);
        $b = random_int(2, 9);
        $is_sum = random_int(0, 1) === 1;
        $answer = $is_sum ? $a + $b : $a * $b;
        $this->session->set_userdata('contact_captcha', array(
            'answer' => (string) $answer,
            'issued_at' => time(),
        ));
        return $a . ' ' . ($is_sum ? '+' : '×') . ' ' . $b;
    }

    /** One-time check: correct answer, not expired, and not submitted instantly. */
    private function check_contact_captcha()
    {
        $data = $this->session->userdata('contact_captcha');
        $this->session->unset_userdata('contact_captcha');
        if (!is_array($data) || !isset($data['answer'], $data['issued_at'])) {
            return FALSE;
        }
        $age = time() - (int) $data['issued_at'];
        if ($age < 2 || $age > 1800) {
            return FALSE;
        }
        $given = trim((string) $this->input->post('captcha'));
        return $given !== '' && hash_equals((string) $data['answer'], $given);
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
            array('loc' => $base . '/terms', 'priority' => '0.5', 'freq' => 'yearly'),
            array('loc' => $base . '/refund', 'priority' => '0.4', 'freq' => 'yearly'),
            array('loc' => $base . '/product-policy', 'priority' => '0.4', 'freq' => 'yearly'),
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

    public function privacy()
    {
        $this->render_page('privacy', 'Privacy Policy');
    }

    public function terms()
    {
        $this->render_page('terms', 'Terms of Service');
    }

    public function refund()
    {
        $this->render_page('refund', 'Refund Policy');
    }

    public function product_policy()
    {
        $this->render_page('product_policy', 'Product Policy');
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

    /** Public verification/reset pages use the ?lang= sent in the email link. */
    private function page_language()
    {
        $lang = strtolower(trim((string) $this->input->get('lang')));
        return $lang === 'id' ? 'id' : 'en';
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
            'terms' => '/terms',
            'refund' => '/refund',
            'product_policy' => '/product-policy',
        );
        $descriptions = array(
            'home' => 'Byderr menghubungkan warga sekitar lewat chat, panggilan, peta, dan order aman. Temukan bisnis terdekat, berbagi lokasi, dan bertransaksi dengan verifikasi identitas.',
            'features' => 'Fitur Byderr: chat realtime, panggilan suara dan video, peta bisnis sekitar, order dengan jarak dihitung server, verifikasi identitas, dan pengingat lokasi.',
            'about' => 'Kenali Byderr: aplikasi sekitar yang membantu warga menemukan bisnis lokal, bertukar pesan, dan bertransaksi dengan aman.',
            'contact' => 'Hubungi tim Byderr untuk pertanyaan, masukan, atau bantuan. Kirim pesan lewat formulir kontak resmi.',
            'privacy' => 'Kebijakan privasi Byderr: data yang dikumpulkan, tujuan pemrosesan, masa simpan, dan hak pengguna.',
            'terms' => 'Syarat dan ketentuan penggunaan aplikasi Byderr.',
            'refund' => 'Kebijakan pengembalian dana Byderr untuk layanan dan order.',
            'product_policy' => 'Kebijakan produk dan layanan Byderr.',
        );
        $data = array(
            'web_name' => $this->web_name,
            'page_title' => $page_title,
            'current_page' => $page,
            'admin_user' => $this->admin_user,
            'page_description' => isset($descriptions[$page]) ? $descriptions[$page] : $descriptions['home'],
            'page_canonical' => $base . (isset($paths[$page]) ? $paths[$page] : '/'),
            'page_image' => $base . '/assets/brand_app_icon.png?v=2',
            'page_robots' => isset($paths[$page]) ? 'index,follow' : 'noindex,nofollow',
        );
        if (is_array($extra)) {
            $data = array_merge($data, $extra);
        }

        $this->load->view('pages/header', $data);
        $this->load->view('pages/' . $page, $data);
        $this->load->view('pages/footer', $data);
    }
}
