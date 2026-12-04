<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Scheduled privacy maintenance. Run from the host:
 *   docker exec cms_sekitarin_app php /var/www/html/index.php sek_maintenance purge
 */
class Sek_maintenance extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (PHP_SAPI !== 'cli') {
            show_404();
        }
        $this->load->database();
    }

    public function purge()
    {
        $this->load->model('sek_identity_model');
        $count = (int) $this->sek_identity_model->purge_documents();
        $this->load->model('sek_trust_model');
        $business = (int) $this->sek_trust_model->purge_business_documents();
        echo 'purged=' . $count . ' business_purged=' . $business . "\n";
    }
}
