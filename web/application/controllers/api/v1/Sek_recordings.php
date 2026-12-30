<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Sek_api_base.php';

/** Server-side call recording via LiveKit Egress (audio-only MP4). */
class Sek_recordings extends Sek_api_base
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('sek_livekit');
        $this->load->model('sek_call_model');
    }

    /** POST /calls/{id}/recording/start */
    public function start($call_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $call = $this->accessible_call((int) $call_id);
        if ($call === NULL) return;
        if (!in_array((string) $call['status'], array('answered', 'active'), TRUE)) {
            $this->api_response->error('unprocessable', 'Panggilan belum aktif.', 422);
            return;
        }
        $active = $this->db->where('call_id', (int) $call_id)->where('status', 'recording')
            ->limit(1)->get('sek_call_recording')->row_array();
        if (is_array($active)) {
            $this->api_response->error('conflict', 'Perekaman sedang berjalan.', 409);
            return;
        }
        $file_name = 'call-' . (int) $call_id . '-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.mp4';
        $result = $this->twirp('livekit.Egress/StartRoomCompositeEgress', array(
            'roomName' => (string) $call['room'],
            'audioOnly' => TRUE,
            'fileOutputs' => array(array(
                'fileType' => 'MP4',
                'filepath' => '/out/' . $file_name,
            )),
        ));
        if ($result === NULL || empty($result['egressId'])) {
            $this->api_response->error(
                'recording_unavailable',
                'Perekam panggilan belum tersedia di server. Pastikan layanan LiveKit Egress aktif.',
                502
            );
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_call_recording', array(
            'call_id' => (int) $call_id,
            'conversation_id' => $call['conversation_id'] !== NULL ? (int) $call['conversation_id'] : NULL,
            'room' => (string) $call['room'],
            'egress_id' => (string) $result['egressId'],
            'file_name' => $file_name,
            'status' => 'recording',
            'started_by_user_id' => (int) $this->api_auth->user_id(),
            'created_at' => $now,
        ));
        $recording_id = (int) $this->db->insert_id();
        $row = $this->db->where('recording_id', $recording_id)->get('sek_call_recording')->row_array();
        $this->api_response->json(array('recording' => $this->payload($row)), 201);
    }

    /** POST /calls/{id}/recording/stop */
    public function stop($call_id = 0)
    {
        if (!$this->require_method('POST') || !$this->require_auth()) return;
        $call = $this->accessible_call((int) $call_id);
        if ($call === NULL) return;
        $row = $this->db->where('call_id', (int) $call_id)->where('status', 'recording')
            ->order_by('recording_id', 'DESC')->limit(1)->get('sek_call_recording')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Tidak ada perekaman aktif.', 404);
            return;
        }
        if (!empty($row['egress_id'])) {
            $this->twirp('livekit.Egress/StopEgress', array('egressId' => (string) $row['egress_id']));
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->where('recording_id', (int) $row['recording_id'])->update('sek_call_recording', array(
            'status' => 'processing',
            'stopped_at' => $now,
        ));
        $fresh = $this->db->where('recording_id', (int) $row['recording_id'])->get('sek_call_recording')->row_array();
        $this->api_response->ok(array('recording' => $this->payload($fresh)));
    }

    /** GET /calls/{id}/recordings */
    public function index($call_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $call = $this->accessible_call((int) $call_id);
        if ($call === NULL) return;
        $rows = $this->db->where('call_id', (int) $call_id)->order_by('recording_id', 'DESC')
            ->limit(20)->get('sek_call_recording')->result_array();
        $data = array();
        foreach ($rows as $row) {
            $row = $this->refresh_status($row);
            $data[] = $this->payload($row);
        }
        $this->api_response->ok(array('data' => $data));
    }

    /** GET /recordings/{id}/file — stream the recorded audio/video file. */
    public function file($recording_id = 0)
    {
        if (!$this->require_method('GET') || !$this->require_auth()) return;
        $row = $this->db->where('recording_id', (int) $recording_id)->limit(1)
            ->get('sek_call_recording')->row_array();
        if (!is_array($row)) {
            $this->api_response->error('not_found', 'Rekaman tidak ditemukan.', 404);
            return;
        }
        $call = $this->accessible_call((int) $row['call_id']);
        if ($call === NULL) return;
        $row = $this->refresh_status($row);
        $path = $this->file_path($row['file_name']);
        if ((string) $row['status'] !== 'completed' || !is_file($path)) {
            $this->api_response->error('not_found', 'File rekaman belum tersedia.', 404);
            return;
        }
        header('Content-Type: video/mp4');
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . basename($row['file_name']) . '"');
        readfile($path);
        exit;
    }

    private function accessible_call($call_id)
    {
        $call = $this->sek_call_model->find((int) $call_id);
        if (is_array($call)) {
            $call = $this->sek_call_model->for_user((int) $call_id, (int) $this->api_auth->user_id());
        }
        if (!is_array($call)) {
            $this->api_response->error('not_found', 'Panggilan tidak ditemukan.', 404);
            return NULL;
        }
        return $call;
    }

    private function file_path($file_name)
    {
        return FCPATH . 'data/recordings/' . basename((string) $file_name);
    }

    private function refresh_status($row)
    {
        if ((string) $row['status'] === 'recording') {
            $call = $this->sek_call_model->find((int) $row['call_id']);
            $call_active = is_array($call) && in_array((string) $call['status'], array('answered', 'active', 'ringing'), TRUE);
            if (!$call_active) {
                if (!empty($row['egress_id'])) {
                    $this->twirp('livekit.Egress/StopEgress', array('egressId' => (string) $row['egress_id']));
                }
                $this->db->where('recording_id', (int) $row['recording_id'])->update('sek_call_recording', array(
                    'status' => 'processing',
                    'stopped_at' => gmdate('Y-m-d H:i:s'),
                ));
                $row['status'] = 'processing';
                $row['stopped_at'] = gmdate('Y-m-d H:i:s');
            } else {
                return $row;
            }
        }
        $path = $this->file_path($row['file_name']);
        if (is_file($path) && filesize($path) > 0) {
            $size = (int) filesize($path);
            if ((string) $row['status'] !== 'completed' || (int) $row['file_size'] !== $size) {
                $this->db->where('recording_id', (int) $row['recording_id'])
                    ->update('sek_call_recording', array('status' => 'completed', 'file_size' => $size));
                $row['status'] = 'completed';
                $row['file_size'] = $size;
            }
        }
        return $row;
    }

    private function payload($row)
    {
        $completed = (string) $row['status'] === 'completed';
        return array(
            'recording_id' => (int) $row['recording_id'],
            'call_id' => (int) $row['call_id'],
            'status' => (string) $row['status'],
            'file_size' => (int) $row['file_size'],
            'file_url' => $completed ? '/api/v1/recordings/' . (int) $row['recording_id'] . '/file' : NULL,
            'created_at' => $this->utc($row['created_at']),
            'stopped_at' => $row['stopped_at'] !== NULL ? $this->utc($row['stopped_at']) : NULL,
        );
    }

    private function twirp($method, array $payload)
    {
        $url = $this->sek_livekit->internal_url() . '/twirp/' . $method;
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $handle = curl_init($url);
        curl_setopt_array($handle, array(
            CURLOPT_POST => TRUE,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->sek_livekit->egress_token(),
            ),
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
        ));
        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);
        if ($response === FALSE || $status < 200 || $status >= 300) return NULL;
        $decoded = json_decode((string) $response, TRUE);
        return is_array($decoded) ? $decoded : NULL;
    }
}
