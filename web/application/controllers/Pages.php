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
        $this->render_page('contact', 'Contact');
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
        $data = array(
            'web_name' => $this->web_name,
            'page_title' => $page_title,
            'current_page' => $page,
            'admin_user' => $this->admin_user,
        );
        if (is_array($extra)) {
            $data = array_merge($data, $extra);
        }

        $this->load->view('pages/header', $data);
        $this->load->view('pages/' . $page, $data);
        $this->load->view('pages/footer', $data);
    }
}
