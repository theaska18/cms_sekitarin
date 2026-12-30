<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Create in-app notifications and enqueue push messages per device. */
class Sek_notifier
{
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->database();
        $this->CI->load->library('sek_i18n');
    }

    public function notify_user($user_id, $type, $title, $body, $data = array())
    {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return NULL;
        }
        $now = gmdate('Y-m-d H:i:s');
        $lang = $this->CI->sek_i18n->user_locale($user_id);
        list($title, $body) = $this->CI->sek_i18n->localize($lang, $type, $title, $body, $data);
        $json = $data ? json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : NULL;
        // Chat previews stay out of persisted notifications and push payloads;
        // the app loads the real message preview locally from the conversation.
        $stored_body = (string) $body;
        if ((string) $type === 'chat_message') {
            $stored_body = $lang === 'id' ? 'Pesan baru' : 'New message';
        }
        $this->CI->db->insert('sek_notification', array(
            'user_id' => $user_id,
            'type' => (string) $type,
            'title' => mb_substr((string) $title, 0, 150),
            'body' => mb_substr($stored_body, 0, 500),
            'data_json' => $json,
            'created_at' => $now,
        ));
        $notification_id = (int) $this->CI->db->insert_id();
        $this->publish_created($user_id, $type, $notification_id, FALSE, $title, $stored_body, $data);

        $devices = $this->CI->db->select('device_id, push_token')
            ->where('user_id', $user_id)
            ->where('revoked_at IS NULL', NULL, FALSE)
            ->where('push_token IS NOT NULL', NULL, FALSE)
            ->where('push_token !=', '')
            ->get('sek_device')
            ->result_array();
        $push_title = (string) $title;
        $push_body = $stored_body;
        foreach ($devices as $device) {
            $this->CI->db->insert('sek_push_queue', array(
                'notification_id' => $notification_id,
                'user_id' => $user_id,
                'device_id' => (int) $device['device_id'],
                'push_token' => (string) $device['push_token'],
                'title' => mb_substr($push_title, 0, 150),
                'body' => mb_substr($push_body, 0, 500),
                'data_json' => $json,
                'status' => 'pending',
                'next_attempt_at' => $now,
                'created_at' => $now,
            ));
        }
        // Repeat order/offer alerts like a Shopee-style ringing reminder
        // until the recipient responds (the worker skips handled orders).
        if (in_array((string) $type, array('order_new', 'order_request', 'order_offer'), TRUE)) {
            $reminder_data = is_array($data) ? $data : array();
            $reminder_data['reminder'] = 1;
            $reminder_json = json_encode($reminder_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            foreach (array(15, 30, 45, 60) as $delay) {
                foreach ($devices as $device) {
                    $this->CI->db->insert('sek_push_queue', array(
                        'notification_id' => $notification_id,
                        'user_id' => $user_id,
                        'device_id' => (int) $device['device_id'],
                        'push_token' => (string) $device['push_token'],
                        'title' => mb_substr($push_title, 0, 150),
                        'body' => mb_substr($push_body, 0, 500),
                        'data_json' => $reminder_json,
                        'status' => 'pending',
                        'next_attempt_at' => gmdate('Y-m-d H:i:s', time() + (int) $delay),
                        'created_at' => $now,
                    ));
                }
            }
        }
        return $notification_id;
    }

    /**
     * One row per (user, type, aggregate_key) while unread. Subsequent actors
     * update the sentence to "Asep Kamaludin dan 6 lainnya …" instead of
     * creating separate notifications.
     */
    public function notify_aggregated(
        $user_id,
        $type,
        $aggregate_key,
        $actor_name,
        $action,
        $body,
        $data = array()
    ) {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return NULL;
        }
        $actor_name = trim((string) $actor_name);
        if ($actor_name === '') {
            $actor_name = 'Seseorang';
        }
        $now = gmdate('Y-m-d H:i:s');
        $existing = $this->CI->db
            ->select('notification_id, data_json')
            ->where('user_id', $user_id)
            ->where('type', (string) $type)
            ->where('aggregate_key', (string) $aggregate_key)
            ->where('read_at IS NULL', NULL, FALSE)
            ->order_by('notification_id', 'DESC')
            ->limit(1)
            ->get('sek_notification')
            ->row_array();
        $actors = array();
        if (is_array($existing) && !empty($existing['data_json'])) {
            $decoded = json_decode((string) $existing['data_json'], TRUE);
            if (is_array($decoded) && isset($decoded['actors']) && is_array($decoded['actors'])) {
                $actors = array_values(array_filter(array_map('strval', $decoded['actors'])));
            }
        }
        if (!in_array($actor_name, $actors, TRUE)) {
            $actors[] = $actor_name;
        }
        $count = count($actors);
        $summary = $count <= 1
            ? $actors[0]
            : $actors[0] . ' dan ' . ($count - 1) . ' lainnya';
        $lang = $this->CI->sek_i18n->user_locale($user_id);
        $localized_title = $this->CI->sek_i18n->aggregated_title($lang, $type, $actors);
        $title = mb_substr(
            $localized_title !== NULL ? $localized_title : $summary . ' ' . $action,
            0,
            150
        );
        list($title, $localized_body) =
            $this->CI->sek_i18n->localize($lang, $type, $title, $body, $payload);
        $body = $localized_body;
        $payload = array_merge((array) $data, array(
            'actors' => $actors,
            'actor_count' => $count,
            'aggregate_key' => (string) $aggregate_key,
        ));
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (is_array($existing)) {
            $this->CI->db->where('notification_id', (int) $existing['notification_id'])
                ->update('sek_notification', array(
                    'title' => $title,
                    'body' => mb_substr((string) $body, 0, 500),
                    'data_json' => $json,
                    'created_at' => $now,
                ));
            $this->publish_created($user_id, $type, (int) $existing['notification_id'], TRUE, $title, $body, $payload);
            return (int) $existing['notification_id'];
        }

        $this->CI->db->insert('sek_notification', array(
            'user_id' => $user_id,
            'type' => (string) $type,
            'aggregate_key' => (string) $aggregate_key,
            'title' => $title,
            'body' => mb_substr((string) $body, 0, 500),
            'data_json' => $json,
            'created_at' => $now,
        ));
        $notification_id = (int) $this->CI->db->insert_id();
        $this->publish_created($user_id, $type, $notification_id, FALSE, $title, $body, $data);
        $this->enqueue_push($user_id, $notification_id, $title, $body, $json, $now);
        return $notification_id;
    }

    /**
     * Tell the owner's live sockets that an in-app notification changed so
     * badges and the notification list update without polling.
     */
    private function publish_created($user_id, $type, $notification_id, $aggregate, $title = '', $body = '', $data = array())
    {
        if ((int) $user_id <= 0) {
            return;
        }
        $this->CI->load->library('sek_realtime');
        $this->CI->sek_realtime->publish_user((int) $user_id, 'notification.created', array(
            'notification_id' => (int) $notification_id,
            'type' => (string) $type,
            'aggregate' => (bool) $aggregate,
            'title' => (string) $title,
            'body' => (string) $body,
            'data' => is_array($data) ? $data : array(),
        ));
    }

    private function enqueue_push($user_id, $notification_id, $title, $body, $json, $now)
    {
        $devices = $this->CI->db->select('device_id, push_token')
            ->where('user_id', (int) $user_id)
            ->where('revoked_at IS NULL', NULL, FALSE)
            ->where('push_token IS NOT NULL', NULL, FALSE)
            ->where('push_token !=', '')
            ->get('sek_device')
            ->result_array();
        foreach ($devices as $device) {
            $this->CI->db->insert('sek_push_queue', array(
                'notification_id' => $notification_id,
                'user_id' => (int) $user_id,
                'device_id' => (int) $device['device_id'],
                'push_token' => (string) $device['push_token'],
                'title' => mb_substr((string) $title, 0, 150),
                'body' => mb_substr((string) $body, 0, 500),
                'data_json' => $json,
                'status' => 'pending',
                'next_attempt_at' => $now,
                'created_at' => $now,
            ));
        }
    }

    public function notify_users($user_ids, $type, $title, $body, $data = array())
    {
        $sent = array();
        foreach (array_unique(array_map('intval', $user_ids)) as $user_id) {
            if ($user_id > 0 && !isset($sent[$user_id])) {
                $this->notify_user($user_id, $type, $title, $body, $data);
                $sent[$user_id] = TRUE;
            }
        }
        return $sent;
    }

    /**
     * Enqueue a push-only message (no in-app notification row).
     * Used for call invitations/cancellations so nothing lingers in the feed.
     */
    public function push_users($user_ids, $title, $body, $data = array())
    {
        $now = gmdate('Y-m-d H:i:s');
        $json = $data ? json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : NULL;
        $sent = array();
        foreach (array_unique(array_map('intval', $user_ids)) as $user_id) {
            if ($user_id <= 0 || isset($sent[$user_id])) {
                continue;
            }
            $devices = $this->CI->db->select('device_id, push_token')
                ->where('user_id', $user_id)
                ->where('revoked_at IS NULL', NULL, FALSE)
                ->where('push_token IS NOT NULL', NULL, FALSE)
                ->where('push_token !=', '')
                ->get('sek_device')
                ->result_array();
            foreach ($devices as $device) {
                $this->CI->db->insert('sek_push_queue', array(
                    'notification_id' => NULL,
                    'user_id' => $user_id,
                    'device_id' => (int) $device['device_id'],
                    'push_token' => (string) $device['push_token'],
                    'title' => mb_substr((string) $title, 0, 150),
                    'body' => mb_substr((string) $body, 0, 500),
                    'data_json' => $json,
                    'status' => 'pending',
                    'next_attempt_at' => $now,
                    'created_at' => $now,
                ));
            }
            $sent[$user_id] = TRUE;
        }
        return $sent;
    }
}
