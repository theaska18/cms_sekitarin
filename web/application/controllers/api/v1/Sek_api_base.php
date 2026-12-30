<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Shared plumbing for the Sekitar /api/v1 controllers. */
class Sek_api_base extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->apply_cors();
        $this->load->database();
        $this->load->library(array('api_response', 'api_auth', 'api_validation', 'sek_mailer', 'sek_realtime', 'sek_notifier'));
        $this->load->model(array('sek_user_model', 'sek_account_model', 'sek_media_model', 'sek_social_model', 'sek_chat_model', 'sek_post_model', 'sek_notification_model', 'sek_order_model', 'sek_call_model'));
    }

    /** Allow the Flutter web app (and local dev) to call the API from a browser. */
    protected function apply_cors()
    {
        $origin = isset($_SERVER['HTTP_ORIGIN']) ? trim((string) $_SERVER['HTTP_ORIGIN']) : '';
        $allowed = $origin === 'https://app.byderr.com'
            || $origin === 'https://byderr.com'
            || $origin === 'https://www.byderr.com'
            || preg_match('#^http://(localhost|127\.0\.0\.1)(:\d+)?$#', $origin) === 1;
        if ($origin !== '' && $allowed) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept, Accept-Language, Range, If-None-Match, Cache-Control, X-Account-Id, X-Requested-With');
            header('Access-Control-Expose-Headers: Content-Length, Content-Range, Content-Disposition, Content-Type, ETag');
            header('Access-Control-Max-Age: 86400');
        }
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    /** Decode the JSON request body. Sends 400 and returns NULL when invalid. */
    protected function body()
    {
        $raw = (string) $this->input->raw_input_stream;
        if (strlen($raw) > 1048576) {
            $this->api_response->error('payload_too_large', 'Body permintaan terlalu besar.', 413);
            return NULL;
        }
        if (trim($raw) === '') {
            return array();
        }
        $payload = json_decode($raw, TRUE);
        if (!is_array($payload)) {
            $this->api_response->error('invalid_json', 'Body harus berupa JSON yang valid.', 400);
            return NULL;
        }
        return $payload;
    }

    protected function require_method($allowed)
    {
        $allowed = is_array($allowed) ? $allowed : array($allowed);
        $method = strtoupper((string) $this->input->method(TRUE));
        if (in_array($method, $allowed, TRUE)) {
            return TRUE;
        }
        $this->api_response->json(
            array('error' => array('code' => 'method_not_allowed', 'message' => 'Metode tidak diizinkan.')),
            405,
            implode(', ', $allowed)
        );
        return FALSE;
    }

    /** Authenticate the request. Sends 401 and returns FALSE on failure. */
    protected function require_auth()
    {
        return $this->api_auth->authenticate(TRUE) !== NULL;
    }

    /**
     * Resolve X-Account-Id and verify active membership.
     * Sends 400/403 and returns NULL when required and invalid.
     */
    protected function account_context($required = TRUE)
    {
        $raw = trim((string) $this->input->get_request_header('X-Account-Id', TRUE));
        if ($raw === '') {
            if ($required) {
                $this->api_response->error('account_required', 'Header X-Account-Id diperlukan.', 400);
            }
            return NULL;
        }
        if (!ctype_digit($raw)) {
            $this->api_response->error('validation_error', 'X-Account-Id tidak valid.', 400);
            return NULL;
        }
        $account = $this->sek_account_model->find((int) $raw);
        $user_id = $this->api_auth->user_id();
        if (!is_array($account) || $user_id === NULL
            || $this->sek_account_model->member_role((int) $account['account_id'], $user_id) === NULL) {
            $this->api_response->error('forbidden', 'Anda tidak memiliki akses ke akun ini.', 403);
            return NULL;
        }
        // Accounts blocked from the CMS (suspended) or archived cannot act.
        if ((string) $account['status'] !== 'active') {
            $this->api_response->error(
                'account_inactive',
                'Akun ini sedang diblokir. Hubungi admin.',
                403
            );
            return NULL;
        }
        return $account;
    }

    /** Active account from X-Account-Id when valid, otherwise the device default. */
    protected function viewer_account_id()
    {
        $raw = trim((string) $this->input->get_request_header('X-Account-Id', TRUE));
        $user_id = $this->api_auth->user_id();
        if ($raw !== '' && ctype_digit($raw) && $user_id !== NULL
            && $this->sek_account_model->member_role((int) $raw, $user_id) !== NULL) {
            return (int) $raw;
        }
        return $this->active_account_id();
    }

    protected function active_account_id()
    {
        $device = $this->api_auth->device();
        $user_id = $this->api_auth->user_id();
        if (!is_array($device) || $user_id === NULL) {
            return NULL;
        }
        if (!empty($device['active_account_id'])
            && $this->sek_account_model->member_role((int) $device['active_account_id'], $user_id) !== NULL) {
            return (int) $device['active_account_id'];
        }
        return $this->sek_account_model->primary_account($user_id);
    }

    protected function user_payload($user)
    {
        return array(
            'user_id' => (int) $user['user_id'],
            'email' => (string) $user['email'],
            'display_name' => (string) $user['display_name'],
            'email_verified' => !empty($user['email_verified_at']),
            'identity_status' => isset($user['identity_status']) ? (string) $user['identity_status'] : 'none',
            'identity_verified' => isset($user['identity_status']) && (string) $user['identity_status'] === 'verified',
            'identity_verified_at' => isset($user['identity_verified_at']) ? $this->utc($user['identity_verified_at']) : NULL,
            'created_at' => $this->utc($user['created_at']),
        );
    }

    /**
     * Verified badge source. Personal accounts inherit the user's identity
     * verification; business accounts need their own approved verification.
     */
    protected function account_verified($account)
    {
        if (!is_array($account)) {
            return FALSE;
        }
        if ((string) ($account['type_code'] ?? '') !== 'personal') {
            return isset($account['business_verify_status'])
                && (string) $account['business_verify_status'] === 'approved';
        }
        return !empty($account['verified_at'])
            || (isset($account['identity_status']) && (string) $account['identity_status'] === 'verified');
    }

    /**
     * Whether a catalog item is currently within its availability window in the
     * business account's time zone. Empty days/times mean always available.
     */
    protected function service_available_now($service, $timezone = 'Asia/Jakarta')
    {
        $days = array();
        if (isset($service['available_days']) && $service['available_days'] !== NULL) {
            foreach (explode(',', (string) $service['available_days']) as $day) {
                $value = (int) trim($day);
                if ($value >= 1 && $value <= 7) {
                    $days[] = $value;
                }
            }
        }
        $zone_name = $timezone !== NULL && (string) $timezone !== '' ? (string) $timezone : 'Asia/Jakarta';
        if (!in_array($zone_name, timezone_identifiers_list(), TRUE)) {
            $zone_name = 'Asia/Jakarta';
        }
        try {
            $now = new DateTime('now', new DateTimeZone($zone_name));
        } catch (Exception $e) {
            $now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
        }
        if ($days && !in_array((int) $now->format('N'), $days, TRUE)) {
            return FALSE;
        }
        if (!empty($service['available_from']) && !empty($service['available_to'])) {
            $minutes = (int) $now->format('H') * 60 + (int) $now->format('i');
            $from = $this->time_minutes($service['available_from']);
            $to = $this->time_minutes($service['available_to']);
            if ($from !== NULL && $to !== NULL && $from !== $to) {
                if ($from < $to) {
                    return $minutes >= $from && $minutes <= $to;
                }
                return $minutes >= $from || $minutes <= $to;
            }
        }
        return TRUE;
    }

    protected function time_minutes($time)
    {
        $parts = explode(':', (string) $time);
        if (!isset($parts[0], $parts[1])) {
            return NULL;
        }
        return ((int) $parts[0]) * 60 + ((int) $parts[1]);
    }

    protected function account_payload($account, $private = FALSE)
    {
        $payload = array(
            'account_id' => (int) $account['account_id'],
            'type_code' => (string) $account['type_code'],
            'handle' => (string) $account['handle'],
            'display_name' => (string) $account['display_name'],
            'bio' => isset($account['bio']) && $account['bio'] !== NULL ? (string) $account['bio'] : NULL,
            'area_id' => !empty($account['area_id']) ? (int) $account['area_id'] : NULL,
            'area_locked' => !empty($account['area_locked']),
            'unit_label' => isset($account['unit_label']) && $account['unit_label'] !== NULL
                ? (string) $account['unit_label'] : NULL,
            'vehicle_plate' => isset($account['vehicle_plate']) && $account['vehicle_plate'] !== NULL
                ? (string) $account['vehicle_plate'] : NULL,
            'avatar_media_id' => !empty($account['avatar_media_id']) ? (int) $account['avatar_media_id'] : NULL,
            'cover_media_id' => !empty($account['cover_media_id']) ? (int) $account['cover_media_id'] : NULL,
            'address' => isset($account['address']) && $account['address'] !== NULL ? (string) $account['address'] : NULL,
            'service_radius_m' => isset($account['service_radius_m']) ? (int) $account['service_radius_m'] : 0,
            'location_mode' => isset($account['location_mode']) ? (string) $account['location_mode'] : 'fixed',
            'fulfill_pickup' => !isset($account['fulfill_pickup']) || (int) $account['fulfill_pickup'] === 1,
            'fulfill_delivery' => !isset($account['fulfill_delivery']) || (int) $account['fulfill_delivery'] === 1,
            'fulfill_internal' => isset($account['fulfill_internal']) && (int) $account['fulfill_internal'] === 1,
            'internal_delivery_base' => isset($account['internal_delivery_base']) ? (float) $account['internal_delivery_base'] : 0.0,
            'internal_delivery_per_km' => isset($account['internal_delivery_per_km']) ? (float) $account['internal_delivery_per_km'] : 0.0,
            'booking_enabled' => !empty($account['booking_enabled']),
            'booking_slot_minutes' => isset($account['booking_slot_minutes']) ? (int) $account['booking_slot_minutes'] : 30,
            'booking_open_time' => isset($account['booking_open_time']) ? (string) $account['booking_open_time'] : '09:00',
            'booking_close_time' => isset($account['booking_close_time']) ? (string) $account['booking_close_time'] : '17:00',
            'timezone' => isset($account['timezone']) && $account['timezone'] !== NULL
                ? (string) $account['timezone'] : 'Asia/Jakarta',
            'is_online' => $this->account_is_online($account),
            'is_active' => $this->account_is_active($account),
            'active_until' => isset($account['active_until']) ? $this->utc($account['active_until']) : NULL,
            'verified' => (string) ($account['type_code'] ?? '') === 'personal'
                ? (!empty($account['verified_at'])
                    || (isset($account['identity_status']) && (string) $account['identity_status'] === 'verified'))
                : (isset($account['business_verify_status']) && (string) $account['business_verify_status'] === 'approved'),
            'location_suspect' => !empty($account['location_suspect']),
            'status' => isset($account['status']) ? (string) $account['status'] : 'active',
            'created_at' => $this->utc(isset($account['created_at']) ? $account['created_at'] : NULL),
            'updated_at' => $this->utc(isset($account['updated_at']) ? $account['updated_at'] : NULL),
        );
        if (isset($account['label_id'])) {
            $payload['type_label'] = (string) $account['label_id'];
        }
        foreach (array('followers_count', 'following_count') as $follow_key) {
            if (array_key_exists($follow_key, $account)) {
                $payload[$follow_key] = (int) $account[$follow_key];
            }
        }
        foreach (array('is_following', 'is_self') as $follow_key) {
            if (array_key_exists($follow_key, $account)) {
                $payload[$follow_key] = !empty($account[$follow_key]);
            }
        }
        if (array_key_exists('allows_presence', $account)) {
            $payload['allows_presence'] = (int) $account['allows_presence'] === 1;
        }
        if ($private) {
            $payload['business_verify_status'] = isset($account['business_verify_status']) ? (string) $account['business_verify_status'] : 'none';
            $payload['location_suspect_at'] = $this->utc(isset($account['location_suspect_at']) ? $account['location_suspect_at'] : NULL);
            $payload['location_suspect_reason'] = isset($account['location_suspect_reason']) && $account['location_suspect_reason'] !== NULL ? (string) $account['location_suspect_reason'] : NULL;
            $payload['location_block_until'] = $this->utc(isset($account['location_block_until']) ? $account['location_block_until'] : NULL);
            $payload['location_block_reason'] = isset($account['location_block_reason']) && $account['location_block_reason'] !== NULL ? (string) $account['location_block_reason'] : NULL;
            $payload['business_verified_at'] = $this->utc(isset($account['business_verified_at']) ? $account['business_verified_at'] : NULL);
            $payload['business_verify_note'] = isset($account['business_verify_note']) && $account['business_verify_note'] !== NULL ? (string) $account['business_verify_note'] : NULL;
            $payload['vehicle_plate'] = isset($account['vehicle_plate']) && $account['vehicle_plate'] !== NULL ? (string) $account['vehicle_plate'] : NULL;
            $payload['phone'] = isset($account['phone']) && $account['phone'] !== NULL ? (string) $account['phone'] : NULL;
            if (isset($account['role'])) {
                $payload['role'] = (string) $account['role'];
            }
        }
        return $payload;
    }

    /**
     * A business is available while its subscription/period is active, no
     * matter whether the owner's personal account is online: it stays on the
     * map at its configured (last known) location.
     */
    protected function account_business_available($account)
    {
        return $this->account_is_active($account);
    }

    protected function account_is_online($account)
    {
        $now = time();
        $presence = !empty($account['presence_updated_at'])
            ? strtotime((string) $account['presence_updated_at']) : 0;
        if (!empty($account['is_online']) && $presence >= $now - 120) {
            return TRUE;
        }
        $location = !empty($account['location_updated_at'])
            ? strtotime((string) $account['location_updated_at']) : 0;
        if ($location >= $now - 120) {
            return TRUE;
        }
        // Fall back to the user's last authenticated API activity so presence
        // still reads online when location sharing is off.
        $device = !empty($account['device_seen_at'])
            ? strtotime((string) $account['device_seen_at']) : 0;
        return $device >= $now - 120;
    }

    protected function account_is_active($account)
    {
        if (isset($account['is_active']) && (int) $account['is_active'] !== 1) {
            return FALSE;
        }
        if (empty($account['active_until'])) {
            return TRUE;
        }
        return (string) $account['active_until'] > gmdate('Y-m-d H:i:s');
    }

    /** Detects obvious scam/gambling/spam content; returns reason code or NULL. */
    protected function moderation_reason($text)
    {
        $text = trim((string) $text);
        if ($text === '') {
            return NULL;
        }
        $lower = mb_strtolower($text);
        if (preg_match('~(slot gacor|judi online|situs slot|maxwin|togel online|kasino online)~i', $lower)) {
            return 'gambling';
        }
        if (preg_match('~(pinjol|pinjaman cepat|investasi bodong|investasi pasti untung|profit pasti)~i', $lower)) {
            return 'financial_scam';
        }
        if (preg_match('~(bit\.ly|tinyurl\.com|s\.id/|linktr\.ee|shorturl\.at)~i', $lower)) {
            return 'shortlink';
        }
        if (preg_match('~((klik|buka|cek) (link|tautan)|hubungi wa|chat wa|wa\.me/).{0,60}(hadiah|bonus|menang|gratis|promo)~i', $lower)) {
            return 'phishing';
        }
        if (preg_match_all('~https?://~i', $lower) >= 4) {
            return 'spam_links';
        }
        return NULL;
    }

    /** Rejects (422) and logs content that fails automatic moderation. */
    protected function moderation_block($text, $context, $ref_id = NULL)
    {
        $reason = $this->moderation_reason($text);
        if ($reason === NULL) {
            return FALSE;
        }
        try {
            if ($this->db->table_exists('sek_moderation_log')) {
                $this->db->insert('sek_moderation_log', array(
                    'user_id' => (int) $this->api_auth->user_id(),
                    'context' => (string) $context,
                    'reason' => $reason,
                    'excerpt' => mb_substr(trim((string) $text), 0, 500),
                    'ref_id' => $ref_id !== NULL ? (int) $ref_id : NULL,
                    'created_at' => gmdate('Y-m-d H:i:s'),
                ));
            }
        } catch (Exception $e) {
        }
        $labels = array(
            'gambling' => 'perjudian online',
            'financial_scam' => 'penipuan finansial',
            'shortlink' => 'tautan pendek',
            'phishing' => 'tautan mencurigakan',
            'spam_links' => 'spam tautan',
        );
        $this->api_response->error(
            'moderation_blocked',
            'Konten diblokir otomatis: terdeteksi ' . (isset($labels[$reason]) ? $labels[$reason] : 'pelanggaran') . '.',
            422
        );
        return TRUE;
    }

    /** Queue webhook deliveries for active business webhook subscriptions. */
    protected function dispatch_webhooks($account_id, $event, $data = array())
    {
        $account_id = (int) $account_id;
        if ($account_id <= 0 || !$this->db->table_exists('sek_webhook')) {
            return;
        }
        $rows = $this->db->where('account_id', $account_id)->where('active', 1)
            ->get('sek_webhook')->result_array();
        if (!$rows) return;
        $now = gmdate('Y-m-d H:i:s');
        $payload = json_encode(array(
            'id' => 'evt_' . bin2hex(random_bytes(8)),
            'event' => (string) $event,
            'account_id' => $account_id,
            'data' => $data,
            'created_at' => $this->utc($now),
        ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        foreach ($rows as $row) {
            $events = array_filter(explode(',', (string) $row['events']));
            if (!in_array('*', $events, TRUE) && !in_array((string) $event, $events, TRUE)) {
                continue;
            }
            $this->db->insert('sek_webhook_delivery', array(
                'webhook_id' => (int) $row['webhook_id'],
                'event' => (string) $event,
                'payload' => $payload,
                'status' => 'pending',
                'attempts' => 0,
                'next_attempt_at' => $now,
                'created_at' => $now,
            ));
        }
    }

    /**
     * Velocity / new-account order limits. Returns TRUE and sends a 429 error
     * when the caller should stop (order creation must return immediately).
     */
    protected function order_risk_blocked($user_id)
    {
        $user_id = (int) $user_id;
        if ($user_id <= 0) {
            return FALSE;
        }
        $user = $this->db->select('created_at')->where('user_id', $user_id)->limit(1)
            ->get('sek_user')->row_array();
        $now = time();
        $since_24h = gmdate('Y-m-d H:i:s', $now - 86400);
        $since_1h = gmdate('Y-m-d H:i:s', $now - 3600);
        $count = function ($table, $column, $since) use ($user_id) {
            if (!$this->db->table_exists($table)) {
                return 0;
            }
            return (int) $this->db->where($column, $user_id)
                ->where('created_at >=', $since)->count_all_results($table);
        };
        $c24 = $count('sek_order', 'customer_user_id', $since_24h)
            + $count('sek_chat_order', 'requester_user_id', $since_24h)
            + $count('sek_broadcast_job', 'requester_user_id', $since_24h);
        $c1h = $count('sek_order', 'customer_user_id', $since_1h)
            + $count('sek_chat_order', 'requester_user_id', $since_1h)
            + $count('sek_broadcast_job', 'requester_user_id', $since_1h);
        $age = is_array($user) && !empty($user['created_at'])
            ? $now - strtotime((string) $user['created_at']) : 999999;
        if ($age < 86400 && ($c24 >= 3 || $c1h >= 2)) {
            $this->api_response->error(
                'risk_limit',
                'Akun baru dibatasi maksimal 3 order per 24 jam. Coba lagi nanti.',
                429
            );
            return TRUE;
        }
        if ($c1h >= 15) {
            $this->api_response->error(
                'risk_limit',
                'Terlalu banyak order dalam waktu singkat. Coba lagi beberapa saat lagi.',
                429
            );
            return TRUE;
        }
        if ($c24 >= 30) {
            $this->api_response->error(
                'risk_limit',
                'Batas order harian tercapai. Coba lagi besok.',
                429
            );
            return TRUE;
        }
        return FALSE;
    }

    protected function message_payload($message, $counts = array(), $viewer_user_id = 0, $reaction_summary = array())
    {
        $deleted = !empty($message['deleted_at']);
        $message_id = (int) $message['message_id'];
        $receipt = isset($counts[$message_id]) ? $counts[$message_id] : array('delivered' => 0, 'read' => 0);
        $payload = array(
            'message_id' => $message_id,
            'conversation_id' => (int) $message['conversation_id'],
            'sender_user_id' => (int) $message['sender_user_id'],
            'sender_account_id' => $message['sender_account_id'] !== NULL ? (int) $message['sender_account_id'] : NULL,
            'sender_name' => isset($message['sender_name']) ? $message['sender_name'] : NULL,
            'sender_avatar_media_id' => !empty($message['sender_avatar_media_id']) ? (int) $message['sender_avatar_media_id'] : NULL,
            'type' => (string) $message['type'],
            'body' => $deleted ? NULL : $message['body'],
            'media_id' => !$deleted && $message['media_id'] !== NULL ? (int) $message['media_id'] : NULL,
            'location' => (!$deleted && $message['latitude'] !== NULL && $message['longitude'] !== NULL) ? array(
                'lat' => (float) $message['latitude'],
                'lng' => (float) $message['longitude'],
                'label' => $message['location_label'],
            ) : NULL,
            'reply_to_message_id' => $message['reply_to_message_id'] !== NULL ? (int) $message['reply_to_message_id'] : NULL,
            'delivered_count' => (int) $receipt['delivered'],
            'read_count' => (int) $receipt['read'],
            'poll' => (!$deleted && (string) $message['type'] === 'poll')
                ? $this->poll_payload($message, (int) $viewer_user_id) : NULL,
            'reactions' => isset($reaction_summary['reactions']) ? $reaction_summary['reactions'] : array(),
            'my_reaction' => isset($reaction_summary['my_reaction']) ? $reaction_summary['my_reaction'] : NULL,
            'edited_at' => $this->utc($message['edited_at']),
            'deleted_at' => $this->utc($message['deleted_at']),
            'created_at' => $this->utc($message['created_at']),
            'safety_flags' => (!$deleted && (string) $message['type'] === 'text')
                ? $this->scam_flags((string) ($message['body'] ?? '')) : array(),
        );
        return $payload;
    }

    /** Heuristic scam signals in a plain-text message (never blocks sending). */
    protected function scam_flags($text)
    {
        $text = trim((string) $text);
        if ($text === '' || strpos($text, 'e2ee:v1:') === 0) {
            return array();
        }
        $lower = mb_strtolower($text);
        $flags = array();
        if (preg_match('~https?://|www\.|t\.me/|wa\.me/|bit\.ly|tinyurl|s\.id/|linktr\.ee~i', $lower)) {
            $flags[] = 'link';
        }
        if (preg_match('~\b(otp|kode verifikasi|verification code|password|sandi|pin|kode rahasia|one[- ]time)\b~i', $lower)) {
            $flags[] = 'credentials';
        }
        if (preg_match('~(transfer di luar|luar aplikasi|rekening pribadi|nomor rekening|no\.? rekening|rekber|dp dulu|transfer dulu|bayar dulu|di luar byderr|whatsapp|telegram|outside the app|off[- ]platform|personal account)~i', $lower)) {
            $flags[] = 'offplatform';
        }
        return array_values(array_unique($flags));
    }

    /** Poll question, options, counts and the viewer's own votes. */
    protected function poll_payload($message, $viewer_user_id)
    {
        $data = json_decode((string) $message['body'], TRUE);
        if (!is_array($data)) {
            return NULL;
        }
        $options = isset($data['options']) && is_array($data['options'])
            ? array_values(array_map('strval', $data['options'])) : array();
        if (empty($options)) {
            return NULL;
        }
        $counts = array_fill(0, count($options), 0);
        $rows = $this->db->select('option_index, COUNT(*) AS total')
            ->where('message_id', (int) $message['message_id'])
            ->group_by('option_index')
            ->get('sek_poll_vote')
            ->result_array();
        $total = 0;
        foreach ($rows as $row) {
            $index = (int) $row['option_index'];
            if ($index >= 0 && $index < count($counts)) {
                $counts[$index] = (int) $row['total'];
                $total += (int) $row['total'];
            }
        }
        $mine = array();
        if ((int) $viewer_user_id > 0) {
            $mineRows = $this->db->select('option_index')
                ->where('message_id', (int) $message['message_id'])
                ->where('user_id', (int) $viewer_user_id)
                ->get('sek_poll_vote')
                ->result_array();
            foreach ($mineRows as $row) {
                $mine[] = (int) $row['option_index'];
            }
        }
        return array(
            'question' => (string) (isset($data['question']) ? $data['question'] : ''),
            'options' => $options,
            'multiple' => !empty($data['multiple']),
            'anonymous' => !empty($data['anonymous']),
            'closes_at' => !empty($data['closes_at']) ? $this->utc($data['closes_at']) : NULL,
            'expired' => !empty($data['closes_at']) && strtotime((string) $data['closes_at']) <= time(),
            'closed' => !empty($data['closed']) || (!empty($data['closes_at']) && strtotime((string) $data['closes_at']) <= time()),
            'creator_user_id' => isset($message['sender_user_id']) ? (int) $message['sender_user_id'] : NULL,
            'counts' => $counts,
            'my_votes' => $mine,
            'total_votes' => $total,
        );
    }

    protected function token_payload($tokens)
    {
        return array(
            'access_token' => $tokens['access_token'],
            'access_expires_at' => $this->utc($tokens['access_expires_at']),
            'refresh_token' => $tokens['refresh_token'],
            'refresh_expires_at' => $this->utc($tokens['refresh_expires_at']),
            'active_account_id' => $tokens['active_account_id'] !== NULL ? (int) $tokens['active_account_id'] : NULL,
        );
    }

    protected function utc($value)
    {
        $iso = app_utc_iso($value);
        return $iso !== NULL ? $iso : $value;
    }

    protected function valid_lat($value)
    {
        return is_numeric($value) && (float) $value >= -90 && (float) $value <= 90;
    }

    protected function valid_lng($value)
    {
        return is_numeric($value) && (float) $value >= -180 && (float) $value <= 180;
    }

    /**
     * Adds follower/following counts and the active account's follow state to
     * an account row before it is turned into an account payload.
     */
    protected function attach_follow_info(&$account, $viewer_user_id = NULL, $viewer_account_id = NULL, $stats = NULL)
    {
        $account_id = (int) $account['account_id'];
        if ($stats === NULL || !isset($stats[$account_id])) {
            $stats = $this->sek_account_model->follow_stats(array($account_id));
        }
        $counts = isset($stats[$account_id]) ? $stats[$account_id] : array(
            'followers_count' => 0,
            'following_count' => 0,
        );
        $is_self = $viewer_user_id !== NULL
            && isset($account['user_id'])
            && (int) $account['user_id'] === (int) $viewer_user_id;
        $account['followers_count'] = (int) $counts['followers_count'];
        $account['following_count'] = (int) $counts['following_count'];
        $account['is_self'] = $is_self;
        $account['is_following'] = (!$is_self && $viewer_account_id !== NULL)
            ? $this->sek_account_model->is_following((int) $viewer_account_id, $account_id)
            : FALSE;
    }
}
