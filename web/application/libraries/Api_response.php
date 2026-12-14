<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** JSON response helpers shared by every /api/v1 controller. */
class Api_response
{
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    public function json($payload, $status = 200, $allow = '')
    {
        if ($allow !== '') {
            $this->CI->output->set_header('Allow: ' . $allow);
        }
        $this->CI->output
            ->set_status_header((int) $status)
            ->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0')
            ->set_header('Pragma: no-cache')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function error($code, $message, $status, $fields = NULL)
    {
        $message = (string) $message;
        $lang = $this->request_language();
        if ($lang !== NULL && $lang !== 'id') {
            try {
                $this->CI->load->library('Sek_i18n');
                $i18n = $this->CI->sek_i18n;
                $message = $i18n->error_message($lang, $message);
                if (is_array($fields) && $fields) {
                    foreach ($fields as $key => $value) {
                        if (is_string($value)) {
                            $fields[$key] = $i18n->error_message($lang, $value);
                        }
                    }
                }
            } catch (Exception $e) {
                // Keep the Indonesian message when localisation is unavailable.
            }
        }
        $error = array('code' => (string) $code, 'message' => $message);
        if (is_array($fields) && $fields) {
            $error['fields'] = $fields;
        }
        $this->json(array('error' => $error), $status);
    }

    /** Accept-Language base code, or NULL when the client sent no header. */
    private function request_language()
    {
        $header = (string) $this->CI->input->get_request_header('Accept-Language', TRUE);
        if ($header === '' && isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            $header = (string) $_SERVER['HTTP_ACCEPT_LANGUAGE'];
        }
        if ($header === '') {
            return NULL;
        }
        $base = strtolower(trim(explode(',', $header)[0]));
        $base = explode(';', $base)[0];
        $base = str_replace('_', '-', $base);
        $base = explode('-', $base)[0];
        if ($base === 'tl') {
            $base = 'fil';
        }
        return $base === '' ? NULL : $base;
    }

    public function ok($payload = array(), $status = 200)
    {
        $this->json($payload, $status);
    }
}
