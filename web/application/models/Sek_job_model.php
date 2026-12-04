<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** PostgreSQL/MySQL backed job queue for asynchronous AI work. */
class Sek_job_model extends CI_Model
{
    const MAX_ATTEMPTS = 3;

    public function enqueue($kind, $ref_id, array $payload = array())
    {
        $kind = (string) $kind;
        $ref_id = (int) $ref_id;
        if ($kind === '' || $ref_id <= 0) {
            return FALSE;
        }
        $existing = $this->db->where('kind', $kind)
            ->where('ref_id', $ref_id)
            ->where_in('status', array('pending', 'processing'))
            ->limit(1)
            ->get('sek_job_queue')
            ->row_array();
        if (is_array($existing)) {
            return (int) $existing['job_id'];
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->insert('sek_job_queue', array(
            'kind' => $kind,
            'ref_id' => $ref_id,
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => $now,
            'payload_json' => $payload ? json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : NULL,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        return (int) $this->db->insert_id();
    }

    /** Reset jobs that were left processing by a crashed worker. */
    public function release_stale($minutes = 10)
    {
        $cutoff = gmdate('Y-m-d H:i:s', time() - max(1, (int) $minutes) * 60);
        $this->db->where('status', 'processing')
            ->where('locked_at <', $cutoff)
            ->update('sek_job_queue', array(
                'status' => 'pending',
                'locked_at' => NULL,
                'locked_by' => NULL,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ));
    }

    /** Claim one job atomically. Returns NULL when the queue is empty. */
    public function claim($worker_id)
    {
        $worker_id = mb_substr((string) $worker_id, 0, 64);
        $this->db->trans_begin();
        $now = gmdate('Y-m-d H:i:s');
        $sql = 'SELECT * FROM sek_job_queue '
            . "WHERE status = 'pending' AND available_at <= ? "
            . 'ORDER BY job_id ASC LIMIT 1 FOR UPDATE SKIP LOCKED';
        $query = $this->db->query($sql, array($now));
        if ($query === FALSE) {
            $this->db->trans_rollback();
            return NULL;
        }
        $job = $query->row_array();
        if (!is_array($job)) {
            $this->db->trans_commit();
            return NULL;
        }
        $this->db->where('job_id', (int) $job['job_id'])->update('sek_job_queue', array(
            'status' => 'processing',
            'attempts' => (int) $job['attempts'] + 1,
            'locked_at' => $now,
            'locked_by' => $worker_id,
            'updated_at' => $now,
        ));
        $this->db->trans_commit();
        $job['attempts'] = (int) $job['attempts'] + 1;
        return $job;
    }

    public function complete($job_id, $status = 'done', $error = '')
    {
        $this->db->where('job_id', (int) $job_id)->update('sek_job_queue', array(
            'status' => $status,
            'locked_at' => NULL,
            'locked_by' => NULL,
            'last_error' => $error !== '' ? mb_substr((string) $error, 0, 255) : NULL,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ));
    }

    public function fail($job, $error)
    {
        $attempts = (int) ($job['attempts'] ?? 0);
        $status = $attempts >= self::MAX_ATTEMPTS ? 'failed' : 'pending';
        $delay = min(3600, 30 * (2 ** min(6, $attempts)));
        $this->db->where('job_id', (int) $job['job_id'])->update('sek_job_queue', array(
            'status' => $status,
            'locked_at' => NULL,
            'locked_by' => NULL,
            'last_error' => mb_substr((string) $error, 0, 255),
            'available_at' => gmdate('Y-m-d H:i:s', time() + $delay),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ));
    }

    public function pending_count()
    {
        return (int) $this->db->where_in('status', array('pending', 'processing'))
            ->count_all_results('sek_job_queue');
    }
}
