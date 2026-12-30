<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Welcome extends CI_Controller
{
    public function index()
    {
        if (!$this->public_landing_page_enabled()) {
            redirect('/admin', 'location', 303);
            return;
        }
        $this->load->library('admin_identity');
        $admin_user = $this->admin_identity->current_user();
        $this->cache_public_page(300);
        $lang = $this->landing_language();

        $this->load->view($lang === 'id' ? 'welcome_message' : 'welcome_message_en', array(
            'web_name' => $this->property_store->web_name('ByDerr'),
            'admin_user' => $admin_user,
            'lang' => $lang,
        ));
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

    private function cache_public_page($seconds = 300)
    {
        $seconds = max(60, (int) $seconds);
        $this->output->set_header('Cache-Control: public, max-age=' . $seconds . ', stale-while-revalidate=60');
        $this->output->set_header('Pragma: public');
        $this->output->set_header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $seconds) . ' GMT');
        $this->output->set_header('Vary: Accept-Language');
    }

    private function public_landing_page_enabled()
    {
        $this->load->library('property_store');
        return $this->property_store->landing_page_enabled();
    }
}
