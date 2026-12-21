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

        $this->load->view('welcome_message', array(
            'web_name' => $this->property_store->web_name('CMSNivo'),
            'admin_user' => $admin_user,
        ));
    }

    private function cache_public_page($seconds = 300)
    {
        $seconds = max(60, (int) $seconds);
        $this->output->set_header('Cache-Control: public, max-age=' . $seconds . ', stale-while-revalidate=60');
        $this->output->set_header('Pragma: public');
        $this->output->set_header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $seconds) . ' GMT');
    }

    private function public_landing_page_enabled()
    {
        $this->load->library('property_store');
        return $this->property_store->landing_page_enabled();
    }
}
