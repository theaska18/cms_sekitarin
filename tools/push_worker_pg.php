<?php
/**
 * Sekitar push worker.
 *
 * Polls sek_push_queue and delivers messages through FCM HTTP v1. Without a
 * service account file the queue rows are marked "skipped" so the plumbing can
 * be tested safely in development.
 */

date_default_timezone_set('UTC');

$config = array(
    'db_host' => getenv('DB_HOST') ?: 'cms-db',
    'db_port' => (int) (getenv('DB_PORT') ?: 3306),
    'db_name' => getenv('DB_NAME') ?: 'cmsdb_sekitarin',
    'db_user' => getenv('DB_USER') ?: '',
    'db_pass' => getenv('DB_PASSWORD') ?: '',
    'credentials' => getenv('SEKITAR_FCM_SERVICE_ACCOUNT') ?: '',
    'poll' => max(2, (int) (getenv('PUSH_POLL_SECONDS') ?: 5)),
);

function log_line($message)
{
    fwrite(STDOUT, '[' . gmdate('c') . '] ' . $message . PHP_EOL);
}

function base64url($data)
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

final class FcmClient
{
    private $credentials;
    private $accessToken = NULL;
    private $accessExpires = 0;

    public function __construct($path)
    {
        $this->credentials = $path !== '' && is_file($path)
            ? json_decode((string) file_get_contents($path), TRUE)
            : NULL;
    }

    public function configured()
    {
        return is_array($this->credentials)
            && !empty($this->credentials['client_email'])
            && !empty($this->credentials['private_key'])
            && !empty($this->credentials['project_id']);
    }

    public function projectId()
    {
        return (string) $this->credentials['project_id'];
    }

    private function accessToken()
    {
        if ($this->accessToken !== NULL && $this->accessExpires > time() + 60) {
            return $this->accessToken;
        }
        $now = time();
        $header = base64url(json_encode(array('alg' => 'RS256', 'typ' => 'JWT')));
        $claims = base64url(json_encode(array(
            'iss' => $this->credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => $this->credentials['token_uri'] ?: 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        )));
        $signature = '';
        $ok = openssl_sign($header . '.' . $claims, $signature, $this->credentials['private_key'], OPENSSL_ALGO_SHA256);
        if (!$ok) {
            throw new RuntimeException('unable to sign FCM service account assertion');
        }
        $jwt = $header . '.' . $claims . '.' . base64url($signature);
        $tokenUri = $this->credentials['token_uri'] ?: 'https://oauth2.googleapis.com/token';
        $handle = curl_init($tokenUri);
        curl_setopt_array($handle, array(
            CURLOPT_POST => TRUE,
            CURLOPT_POSTFIELDS => http_build_query(array(
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            )),
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_TIMEOUT => 15,
        ));
        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_error($handle);
        curl_close($handle);
        if ($body === FALSE || $status !== 200) {
            throw new RuntimeException('FCM oauth failed (' . $status . '): ' . ($error !== '' ? $error : $body));
        }
        $decoded = json_decode((string) $body, TRUE);
        if (!is_array($decoded) || empty($decoded['access_token'])) {
            throw new RuntimeException('FCM oauth response has no access_token');
        }
        $this->accessToken = (string) $decoded['access_token'];
        $this->accessExpires = $now + (int) ($decoded['expires_in'] ?? 3600);
        return $this->accessToken;
    }

    public function send($deviceToken, $title, $body, $data, $platform = 'android')
    {
        // FCM data values must all be strings.
        $stringData = array();
        foreach ((array) $data as $key => $value) {
            $stringData[(string) $key] = is_scalar($value)
                ? (string) $value
                : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        $isCall = isset($stringData['call_event']);
        $isWeb = strtolower((string) $platform) === 'web';
        $kind = isset($stringData['kind']) ? strtolower((string) $stringData['kind']) : '';
        $isOrder = !$isCall && ($kind !== '' && (strpos($kind, 'order') !== FALSE || strpos($kind, 'offer') !== FALSE));
        if ($isCall) {
            // Calls must be data-only so the app can render a native call UI
            // (CallKit / full-screen incoming call) instead of a normal tray
            // notification.
            $stringData['title'] = (string) $title;
            $stringData['body'] = (string) $body;
            $payload = array(
                'message' => array(
                    'token' => (string) $deviceToken,
                    'data' => $stringData,
                    'android' => array(
                        'priority' => 'high',
                        'ttl' => $stringData['call_event'] === 'incoming' ? '50s' : '120s',
                    ),
                    'apns' => array(
                        'headers' => array(
                            'apns-priority' => '10',
                            'apns-push-type' => 'background',
                        ),
                        'payload' => array('aps' => array('content-available' => 1)),
                    ),
                ),
            );
            if ($isWeb) {
                $payload['message']['webpush'] = array(
                    'headers' => array(
                        'TTL' => '50s',
                        'Urgency' => 'high',
                    ),
                );
            }
        } else {
            $channel = $isOrder
                ? 'sekitar_order_v2'
                : (isset($stringData['channel']) && $stringData['channel'] !== ''
                    ? $stringData['channel']
                    : 'sekitar_chat');
            $payload = array(
                'message' => array(
                    'token' => (string) $deviceToken,
                    'notification' => array('title' => (string) $title, 'body' => (string) $body),
                    'data' => $stringData,
                    'android' => array(
                        'priority' => 'high',
                        'notification' => array(
                            'channel_id' => $channel,
                            'sound' => $isOrder ? 'order_chime_loop' : 'default',
                            'default_vibrate_timings' => true,
                            'notification_priority' => 'PRIORITY_HIGH',
                            'visibility' => 'PUBLIC',
                        ),
                    ),
                    'apns' => array('payload' => array('aps' => array('sound' => $isOrder ? 'order_chime_loop.wav' : 'default'))),
                ),
            );
            if ($isWeb) {
                $payload['message']['webpush'] = array(
                    'headers' => array('TTL' => '600s', 'Urgency' => 'normal'),
                    'notification' => array(
                        'title' => (string) $title,
                        'body' => (string) $body,
                        'icon' => '/icons/Icon-192.png',
                        'badge' => '/icons/Icon-192.png',
                    ),
                    'fcm_options' => array('link' => '/'),
                );
            }
        }
        $handle = curl_init('https://fcm.googleapis.com/v1/projects/' . rawurlencode($this->projectId()) . '/messages:send');
        curl_setopt_array($handle, array(
            CURLOPT_POST => TRUE,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $this->accessToken(),
                'Content-Type: application/json',
            ),
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_TIMEOUT => 20,
        ));
        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_error($handle);
        curl_close($handle);
        return array(
            'ok' => $status === 200,
            'status' => $status,
            'body' => (string) $response,
            'error' => $error,
        );
    }
}


function db_connect($config)
{
    $dsn = 'pgsql:host=' . $config['db_host'] . ';port=' . $config['db_port']
        . ';dbname=' . $config['db_name'];
    $db = new PDO($dsn, $config['db_user'], $config['db_pass'], array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ));
    $db->exec("SET TIME ZONE 'UTC'");
    return $db;
}

function db_all($db, $sql, $params = array())
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function db_exec($db, $sql, $params = array())
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

function db_value($db, $sql, $params = array())
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

function json_encode_data($json)
{
    $decoded = $json !== NULL && $json !== '' ? json_decode((string) $json, TRUE) : array();
    $data = array();
    if (is_array($decoded)) {
        foreach ($decoded as $key => $value) {
            $key = (string) $key;
            if (in_array($key, array('message_type', 'from', 'collapse_key'), TRUE)
                || strpos($key, 'google') === 0
                || strpos($key, 'gcm') === 0) {
                continue;
            }
            if (is_scalar($value) || $value === NULL) {
                $data[$key] = (string) $value;
            }
        }
    }
    return $data;
}

function publish_ws($config, $conversation_id, $event, $payload, $exclude_user_id = NULL)
{
    $url = getenv('SEKITAR_WS_PUBLISH_URL') ?: '';
    $secret = getenv('SEKITAR_WS_SECRET') ?: '';
    if ($url === '' || $secret === '') {
        return;
    }
    $body = array(
        'conversation_id' => (int) $conversation_id,
        'event' => (string) $event,
        'payload' => $payload,
    );
    if ($exclude_user_id !== NULL) {
        $body['exclude_user_id'] = (int) $exclude_user_id;
    }
    $handle = curl_init($url);
    curl_setopt_array($handle, array(
        CURLOPT_POST => TRUE,
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'X-Internal-Secret: ' . $secret),
        CURLOPT_RETURNTRANSFER => TRUE,
        CURLOPT_CONNECTTIMEOUT_MS => 500,
        CURLOPT_TIMEOUT_MS => 1500,
    ));
    curl_exec($handle);
    curl_close($handle);
}

function publish_ws_user($config, $user_id, $event, $payload)
{
    $url = getenv('SEKITAR_WS_PUBLISH_URL') ?: '';
    $secret = getenv('SEKITAR_WS_SECRET') ?: '';
    if ($url === '' || $secret === '') {
        return;
    }
    if (substr($url, -8) === '/publish') {
        $url = substr($url, 0, -8) . '/publish-user';
    }
    $body = array('user_id' => (int) $user_id, 'event' => (string) $event, 'payload' => $payload);
    $handle = curl_init($url);
    curl_setopt_array($handle, array(
        CURLOPT_POST => TRUE,
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'X-Internal-Secret: ' . $secret),
        CURLOPT_RETURNTRANSFER => TRUE,
        CURLOPT_CONNECTTIMEOUT_MS => 500,
        CURLOPT_TIMEOUT_MS => 1500,
    ));
    curl_exec($handle);
    curl_close($handle);
}

function queue_call_cancel_push($db, $user_id, $call_id, $conversation_id)
{
    $data = json_encode(array(
        'call_event' => 'cancel',
        'call_id' => (int) $call_id,
        'conversation_id' => (int) $conversation_id,
    ));
    $devices = db_all($db,
        "SELECT device_id, push_token FROM sek_device WHERE user_id = :user_id "
        . "AND revoked_at IS NULL AND push_token IS NOT NULL AND push_token <> ''",
        array(':user_id' => (int) $user_id));
    foreach ($devices as $device) {
        db_exec($db,
            "INSERT INTO sek_push_queue (notification_id, user_id, device_id, push_token, title, body, data_json, status, next_attempt_at, created_at) "
            . "VALUES (NULL, :user_id, :device_id, :token, 'Panggilan berakhir', '', :data, 'pending', "
            . "(now() AT TIME ZONE 'UTC'), (now() AT TIME ZONE 'UTC'))",
            array(
                ':user_id' => (int) $user_id,
                ':device_id' => (int) $device['device_id'],
                ':token' => (string) $device['push_token'],
                ':data' => $data,
            ));
    }
}

function reminder_still_pending($db, $data)
{
    if (empty($data['reminder'])) {
        return TRUE;
    }
    $kind = isset($data['kind']) ? strtolower((string) $data['kind']) : '';
    $orderId = isset($data['order_id']) ? (int) $data['order_id'] : 0;
    $jobId = isset($data['job_id']) ? (int) $data['job_id'] : 0;
    if ($orderId > 0 && (strpos($kind, 'chat_order') !== FALSE || $kind === 'order_offer' || $kind === 'chat_order_offer')) {
        $status = (string) db_value($db, 'SELECT status FROM sek_chat_order WHERE order_id = :id', array(':id' => $orderId));
        return in_array($status, array('mengirim', 'terkirim', 'ditawar'), TRUE);
    }
    if ($orderId > 0 && strpos($kind, 'marketplace_order') !== FALSE) {
        $status = (string) db_value($db, 'SELECT status FROM sek_order WHERE order_id = :id', array(':id' => $orderId));
        return $status === 'pending';
    }
    if ($jobId > 0) {
        $status = (string) db_value($db, 'SELECT status FROM sek_broadcast_job WHERE job_id = :id', array(':id' => $jobId));
        return $status === 'mencari';
    }
    return TRUE;
}

function expire_calls($db, $config)
{
    $rows = db_all($db,
        "SELECT c.call_id, c.caller_user_id, c.callee_user_id, c.conversation_id, "
        . "COALESCE(a.display_name, u.display_name) AS caller_name "
        . "FROM sek_call c "
        . "LEFT JOIN sek_account a ON a.account_id = c.caller_account_id "
        . "LEFT JOIN sek_user u ON u.user_id = c.caller_user_id "
        . "WHERE c.scope = 'direct' AND c.status = 'ringing' "
        . "AND c.created_at < (now() AT TIME ZONE 'UTC') - interval '45 seconds' LIMIT 50");
    foreach ($rows as $row) {
        $callId = (int) $row['call_id'];
        $updated = db_exec($db,
            "UPDATE sek_call SET status = 'missed', ended_at = (now() AT TIME ZONE 'UTC') "
            . "WHERE call_id = :id AND status = 'ringing'",
            array(':id' => $callId));
        if ($updated < 1) {
            continue;
        }
        $payload = array(
            'call_id' => $callId,
            'status' => 'missed',
            'conversation_id' => $row['conversation_id'] !== NULL ? (int) $row['conversation_id'] : 0,
        );
        publish_ws_user($config, (int) $row['caller_user_id'], 'call.ended', $payload);
        publish_ws_user($config, (int) $row['callee_user_id'], 'call.ended', $payload);
        publish_ws_user($config, (int) $row['callee_user_id'], 'call.canceled', $payload);

        $userId = (int) $row['callee_user_id'];
        $title = 'Panggilan tak terjawab';
        $name = (string) ($row['caller_name'] ?: 'Seseorang');
        $dataJson = json_encode(array(
            'call_id' => $callId,
            'conversation_id' => $row['conversation_id'] !== NULL ? (int) $row['conversation_id'] : 0,
        ));
        $notificationId = (int) db_value($db,
            "INSERT INTO sek_notification (user_id, type, title, body, data_json, created_at) "
            . "VALUES (:user_id, 'call_missed', :title, :body, :data, (now() AT TIME ZONE 'UTC')) RETURNING notification_id",
            array(':user_id' => $userId, ':title' => $title, ':body' => $name, ':data' => $dataJson));
        $devices = db_all($db,
            "SELECT device_id, push_token FROM sek_device WHERE user_id = :user_id "
            . "AND revoked_at IS NULL AND push_token IS NOT NULL AND push_token <> ''",
            array(':user_id' => $userId));
        foreach ($devices as $device) {
            db_exec($db,
                "INSERT INTO sek_push_queue (notification_id, user_id, device_id, push_token, title, body, data_json, status, next_attempt_at, created_at) "
                . "VALUES (:notification_id, :user_id, :device_id, :token, :title, :body, :data, 'pending', "
                . "(now() AT TIME ZONE 'UTC'), (now() AT TIME ZONE 'UTC'))",
                array(
                    ':notification_id' => $notificationId,
                    ':user_id' => $userId,
                    ':device_id' => (int) $device['device_id'],
                    ':token' => (string) $device['push_token'],
                    ':title' => $title,
                    ':body' => $name,
                    ':data' => $dataJson,
                ));
        }
        log_line('call ' . $callId . ' marked missed');
    }

    $rows = db_all($db,
        "SELECT call_id, caller_user_id, callee_user_id, conversation_id FROM sek_call "
        . "WHERE scope = 'direct' AND status = 'answered' "
        . "AND COALESCE(last_activity_at, answered_at, created_at) < (now() AT TIME ZONE 'UTC') - interval '180 seconds' LIMIT 50");
    foreach ($rows as $row) {
        $callId = (int) $row['call_id'];
        $updated = db_exec($db,
            "UPDATE sek_call SET status = 'ended', ended_at = (now() AT TIME ZONE 'UTC'), "
            . "duration_seconds = GREATEST(0, EXTRACT(EPOCH FROM ((now() AT TIME ZONE 'UTC') - answered_at))::int) "
            . "WHERE call_id = :id AND status = 'answered'",
            array(':id' => $callId));
        if ($updated < 1) {
            continue;
        }
        $conversationId = $row['conversation_id'] !== NULL ? (int) $row['conversation_id'] : 0;
        $payload = array('call_id' => $callId, 'status' => 'ended', 'conversation_id' => $conversationId);
        $callerId = (int) $row['caller_user_id'];
        $calleeId = (int) $row['callee_user_id'];
        publish_ws_user($config, $callerId, 'call.ended', $payload);
        publish_ws_user($config, $calleeId, 'call.ended', $payload);
        queue_call_cancel_push($db, $callerId, $callId, $conversationId);
        queue_call_cancel_push($db, $calleeId, $callId, $conversationId);
        log_line('call ' . $callId . ' ended (no heartbeat)');
    }

    $rows = db_all($db,
        "SELECT call_id, conversation_id FROM sek_call WHERE scope = 'group' AND status = 'active' "
        . "AND created_at < (now() AT TIME ZONE 'UTC') - interval '4 hours' LIMIT 20");
    foreach ($rows as $row) {
        $callId = (int) $row['call_id'];
        $updated = db_exec($db,
            "UPDATE sek_call SET status = 'ended', ended_at = (now() AT TIME ZONE 'UTC') "
            . "WHERE call_id = :id AND status = 'active'",
            array(':id' => $callId));
        if ($updated < 1) {
            continue;
        }
        $conversationId = (int) $row['conversation_id'];
        publish_ws($config, $conversationId, 'call.ended', array(
            'conversation_id' => $conversationId,
            'active_call' => NULL,
        ));
        log_line('group call ' . $callId . ' expired');
    }
}

function process_scheduled_lives($db, $config)
{
    $rows = db_all($db,
        "SELECT l.live_id, l.title, l.host_user_id, COALESCE(u.locale, 'id') AS locale "
        . "FROM sek_live l LEFT JOIN sek_user u ON u.user_id = l.host_user_id "
        . "WHERE l.status = 'scheduled' AND l.scheduled_at IS NOT NULL "
        . "AND l.scheduled_at <= (now() AT TIME ZONE 'UTC') AND l.reminder_sent_at IS NULL "
        . "ORDER BY l.scheduled_at ASC LIMIT 20");
    foreach ($rows as $row) {
        $liveId = (int) $row['live_id'];
        $updated = db_exec($db,
            "UPDATE sek_live SET reminder_sent_at = (now() AT TIME ZONE 'UTC'), "
            . "updated_at = (now() AT TIME ZONE 'UTC') "
            . "WHERE live_id = :id AND reminder_sent_at IS NULL",
            array(':id' => $liveId));
        if ($updated < 1) {
            continue;
        }
        $userId = (int) $row['host_user_id'];
        $title = (string) $row['title'];
        $isId = strtolower(substr((string) $row['locale'], 0, 2)) === 'id';
        $notifTitle = $isId ? 'Waktunya mulai live' : 'Time to go live';
        $body = $isId
            ? 'Jadwal live ' . $title . ' sudah tiba. Mulai siaran sekarang.'
            : 'Scheduled live ' . $title . ' is due. Start broadcasting now.';
        $data = json_encode(array(
            'live_id' => $liveId,
            'kind' => 'live_host_reminder',
            'title' => $title,
        ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $notificationId = (int) db_value($db,
            "INSERT INTO sek_notification (user_id, type, title, body, data_json, created_at) "
            . "VALUES (:user_id, 'live_reminder', :title, :body, :data, (now() AT TIME ZONE 'UTC')) RETURNING notification_id",
            array(':user_id' => $userId, ':title' => $notifTitle, ':body' => $body, ':data' => $data));
        $devices = db_all($db,
            "SELECT device_id, push_token FROM sek_device WHERE user_id = :user_id "
            . "AND revoked_at IS NULL AND push_token IS NOT NULL AND push_token <> ''",
            array(':user_id' => $userId));
        foreach ($devices as $device) {
            db_exec($db,
                "INSERT INTO sek_push_queue (notification_id, user_id, device_id, push_token, title, body, data_json, status, next_attempt_at, created_at) "
                . "VALUES (:notification_id, :user_id, :device_id, :token, :title, :body, :data, 'pending', "
                . "(now() AT TIME ZONE 'UTC'), (now() AT TIME ZONE 'UTC'))",
                array(
                    ':notification_id' => $notificationId,
                    ':user_id' => $userId,
                    ':device_id' => (int) $device['device_id'],
                    ':token' => (string) $device['push_token'],
                    ':title' => $notifTitle,
                    ':body' => $body,
                    ':data' => $data,
                ));
        }
        publish_ws_user($config, $userId, 'notification.created', array(
            'notification_id' => $notificationId,
            'type' => 'live_reminder',
            'title' => $notifTitle,
        ));
        log_line('scheduled live ' . $liveId . ' reminder sent to host ' . $userId);
    }
}


function encrypt_message_body($plain)
{
    $secret = trim((string) (getenv('SEKITAR_MESSAGE_KEY') ?: getenv('SEKITAR_WS_SECRET')));
    if ($secret === '' || !function_exists('openssl_encrypt')) return $plain;
    $key = hash('sha256', 'sekitar-message-at-rest-v1|' . $secret, TRUE);
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt((string) $plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === FALSE || strlen($tag) !== 16) return $plain;
    return 'enc:v1:' . base64_encode($iv . $tag . $cipher);
}

function process_scheduled_messages($db, $config)
{
    if (!function_exists('db_all')) return;
    try {
        $due = db_all($db,
            "SELECT scheduled_id, conversation_id, sender_user_id, sender_account_id, body, reply_to_message_id "
            . "FROM sek_scheduled_message WHERE status = 'pending' AND send_at <= (now() AT TIME ZONE 'UTC') "
            . "ORDER BY scheduled_id ASC LIMIT 20");
    } catch (Throwable $e) {
        return;
    }
    foreach ($due as $row) {
        $id = (int) $row['scheduled_id'];
        $claimed = db_exec($db,
            "UPDATE sek_scheduled_message SET status = 'sending', updated_at = (now() AT TIME ZONE 'UTC') "
            . "WHERE scheduled_id = :id AND status = 'pending'",
            array(':id' => $id));
        if ($claimed < 1) continue;
        $now = gmdate('Y-m-d H:i:s');
        $conversationId = (int) $row['conversation_id'];
        $senderId = (int) $row['sender_user_id'];
        try {
            db_exec($db,
                "INSERT INTO sek_message (conversation_id, sender_user_id, sender_account_id, type, body, reply_to_message_id, created_at) "
                . "VALUES (:conversation_id, :sender_user_id, :sender_account_id, 'text', :body, :reply_to, :created_at)",
                array(
                    ':conversation_id' => $conversationId,
                    ':sender_user_id' => $senderId,
                    ':sender_account_id' => $row['sender_account_id'] !== NULL ? (int) $row['sender_account_id'] : NULL,
                    ':body' => encrypt_message_body((string) $row['body']),
                    ':reply_to' => $row['reply_to_message_id'] !== NULL ? (int) $row['reply_to_message_id'] : NULL,
                    ':created_at' => $now,
                ));
            $messageId = (int) $db->lastInsertId();
            db_exec($db, "UPDATE sek_scheduled_message SET status = 'sent', message_id = :mid, updated_at = :now WHERE scheduled_id = :id",
                array(':mid' => $messageId, ':now' => $now, ':id' => $id));
            db_exec($db, "UPDATE sek_conversation SET last_message_at = :now, updated_at = :now WHERE conversation_id = :cid",
                array(':now' => $now, ':cid' => $conversationId));
            $sender = db_value($db,
                "SELECT COALESCE(a.display_name, u.display_name, 'Pengguna') FROM sek_user u "
                . "LEFT JOIN sek_account a ON a.account_id = :aid WHERE u.user_id = :uid",
                array(':aid' => $row['sender_account_id'] !== NULL ? (int) $row['sender_account_id'] : NULL, ':uid' => $senderId));
            $payload = array(
                'message_id' => $messageId,
                'conversation_id' => $conversationId,
                'sender_user_id' => $senderId,
                'sender_account_id' => $row['sender_account_id'] !== NULL ? (int) $row['sender_account_id'] : NULL,
                'sender_name' => (string) ($sender ?: 'Pengguna'),
                'type' => 'text',
                'body' => (string) $row['body'],
                'reply_to_message_id' => $row['reply_to_message_id'] !== NULL ? (int) $row['reply_to_message_id'] : NULL,
                'created_at' => gmdate('c', strtotime($now . ' UTC')),
            );
            publish_ws($config, $conversationId, 'message.created', $payload);
            // Notify other conversation members (generic preview) via in-app + push queue.
            $members = db_all($db,
                "SELECT user_id FROM sek_conversation_member WHERE conversation_id = :cid AND user_id <> :uid AND left_at IS NULL",
                array(':cid' => $conversationId, ':uid' => $senderId));
            foreach ($members as $member) {
                $memberId = (int) $member['user_id'];
                $data = array('kind' => 'chat_message', 'conversation_id' => $conversationId, 'message_id' => $messageId);
                $dataJson = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                db_exec($db,
                    "INSERT INTO sek_notification (user_id, type, title, body, data_json, created_at) "
                    . "VALUES (:uid, 'chat_message', 'Pesan baru', 'Pesan baru', :data, :now)",
                    array(':uid' => $memberId, ':data' => $dataJson, ':now' => $now));
                $notificationId = (int) $db->lastInsertId();
                publish_ws_user($config, $memberId, 'notification.created', array(
                    'notification_id' => $notificationId,
                    'type' => 'chat_message',
                ));
                $devices = db_all($db,
                    "SELECT device_id, push_token FROM sek_device WHERE user_id = :uid AND revoked_at IS NULL AND push_token IS NOT NULL AND push_token <> ''",
                    array(':uid' => $memberId));
                foreach ($devices as $device) {
                    db_exec($db,
                        "INSERT INTO sek_push_queue (notification_id, user_id, device_id, push_token, title, body, data_json, status, next_attempt_at, created_at) "
                        . "VALUES (:nid, :uid, :did, :token, 'Pesan baru', 'Pesan baru', :data, 'pending', :now, :now)",
                        array(':nid' => $notificationId, ':uid' => $memberId, ':did' => (int) $device['device_id'],
                              ':token' => (string) $device['push_token'], ':data' => $dataJson, ':now' => $now));
                }
            }
            log_line('scheduled message ' . $id . ' dispatched as message ' . $messageId);
        } catch (Throwable $e) {
            db_exec($db, "UPDATE sek_scheduled_message SET status = 'pending', updated_at = :now WHERE scheduled_id = :id",
                array(':now' => $now, ':id' => $id));
            log_line('scheduled message ' . $id . ' failed: ' . $e->getMessage());
        }
    }
}

function process_call_reminders($db, $config)
{
    try {
        $rows = db_all($db,
            "SELECT schedule_id, conversation_id, title, scheduled_at FROM sek_call_schedule "
            . "WHERE status = 'scheduled' AND reminded_at IS NULL "
            . "AND scheduled_at <= ((now() AT TIME ZONE 'UTC') + interval '5 minutes') "
            . "AND scheduled_at >= ((now() AT TIME ZONE 'UTC') - interval '30 minutes') "
            . "ORDER BY schedule_id ASC LIMIT 20");
    } catch (Throwable $e) {
        return;
    }
    foreach ($rows as $row) {
        $id = (int) $row['schedule_id'];
        $claimed = db_exec($db,
            "UPDATE sek_call_schedule SET reminded_at = (now() AT TIME ZONE 'UTC') WHERE schedule_id = :id AND reminded_at IS NULL",
            array(':id' => $id));
        if ($claimed < 1) continue;
        $conversationId = (int) $row['conversation_id'];
        $title = (string) $row['title'];
        $body = $title . ' segera dimulai.';
        $data = array(
            'kind' => 'call_schedule',
            'conversation_id' => $conversationId,
            'schedule_id' => $id,
            'scheduled_at' => gmdate('c', strtotime((string) $row['scheduled_at'] . ' UTC')),
        );
        $dataJson = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $members = db_all($db,
            "SELECT user_id FROM sek_conversation_member WHERE conversation_id = :cid AND left_at IS NULL",
            array(':cid' => $conversationId));
        $now = gmdate('Y-m-d H:i:s');
        foreach ($members as $member) {
            $memberId = (int) $member['user_id'];
            db_exec($db,
                "INSERT INTO sek_notification (user_id, type, title, body, data_json, created_at) "
                . "VALUES (:uid, 'call_schedule', 'Panggilan grup terjadwal', :body, :data, :now)",
                array(':uid' => $memberId, ':body' => mb_substr($body, 0, 500), ':data' => $dataJson, ':now' => $now));
            $notificationId = (int) $db->lastInsertId();
            publish_ws_user($config, $memberId, 'notification.created', array(
                'notification_id' => $notificationId,
                'type' => 'call_schedule',
            ));
            $devices = db_all($db,
                "SELECT device_id, push_token FROM sek_device WHERE user_id = :uid AND revoked_at IS NULL AND push_token IS NOT NULL AND push_token <> ''",
                array(':uid' => $memberId));
            foreach ($devices as $device) {
                db_exec($db,
                    "INSERT INTO sek_push_queue (notification_id, user_id, device_id, push_token, title, body, data_json, status, next_attempt_at, created_at) "
                    . "VALUES (:nid, :uid, :did, :token, 'Panggilan grup terjadwal', :body, :data, 'pending', :now, :now)",
                    array(':nid' => $notificationId, ':uid' => $memberId, ':did' => (int) $device['device_id'],
                          ':token' => (string) $device['push_token'], ':body' => mb_substr($body, 0, 500),
                          ':data' => $dataJson, ':now' => $now));
            }
        }
        publish_ws($config, $conversationId, 'call_schedule.updated', array(
            'conversation_id' => $conversationId,
            'schedule_id' => $id,
        ));
        log_line('call schedule ' . $id . ' reminders sent');
    }
}

$client = new FcmClient($config['credentials']);
$lastNotice = 0;
log_line('push worker (postgres) started (fcm=' . ($client->configured() ? 'configured' : 'not configured') . ')');

while (TRUE) {
    try {
        $db = db_connect($config);
        expire_calls($db, $config);
        process_scheduled_lives($db, $config);
        process_scheduled_messages($db, $config);
        process_call_reminders($db, $config);
        $rows = db_all($db,
            "SELECT q.queue_id, q.notification_id, q.user_id, q.device_id, q.push_token, q.title, q.body, q.data_json, q.attempts, d.platform AS platform "
            . "FROM sek_push_queue q LEFT JOIN sek_device d ON d.device_id = q.device_id "
            . "WHERE q.status = 'pending' AND q.next_attempt_at <= (now() AT TIME ZONE 'UTC') "
            . "ORDER BY q.queue_id ASC LIMIT 50");

        if (!$client->configured()) {
            if ($rows) {
                $ids = array_map(function ($row) { return (int) $row['queue_id']; }, $rows);
                $placeholders = array();
                $params = array();
                foreach ($ids as $index => $id) {
                    $key = ':id' . $index;
                    $placeholders[] = $key;
                    $params[$key] = $id;
                }
                db_exec($db,
                    "UPDATE sek_push_queue SET status = 'skipped', last_error = 'fcm_not_configured' "
                    . "WHERE queue_id IN (" . implode(',', $placeholders) . ")",
                    $params);
                log_line('marked ' . count($rows) . ' queued push messages as skipped (no FCM credentials)');
            } elseif (time() - $lastNotice > 300) {
                log_line('waiting for push jobs; FCM credentials not configured');
                $lastNotice = time();
            }
            $db = NULL;
            sleep($config['poll']);
            continue;
        }

        foreach ($rows as $row) {
            $data = json_encode_data($row['data_json']);
            if (!reminder_still_pending($db, $data)) {
                db_exec($db,
                    "UPDATE sek_push_queue SET status = 'skipped', attempts = attempts + 1, "
                    . "last_error = 'already_handled' WHERE queue_id = :id",
                    array(':id' => (int) $row['queue_id']));
                continue;
            }
            try {
                $send = $client->send($row['push_token'], $row['title'], $row['body'], $data, (string) ($row['platform'] ?? 'android'));
            } catch (Throwable $error) {
                $send = array('ok' => FALSE, 'status' => 0, 'body' => '', 'error' => $error->getMessage());
            }
            $queueId = (int) $row['queue_id'];
            if ($send['ok']) {
                db_exec($db,
                    "UPDATE sek_push_queue SET status = 'sent', attempts = attempts + 1, "
                    . "sent_at = (now() AT TIME ZONE 'UTC'), last_error = NULL WHERE queue_id = :id",
                    array(':id' => $queueId));
                $payload = $row['data_json'] !== NULL && $row['data_json'] !== ''
                    ? json_decode((string) $row['data_json'], TRUE) : NULL;
                if (is_array($payload) && !empty($payload['message_id']) && !empty($payload['conversation_id'])) {
                    $messageId = (int) $payload['message_id'];
                    $conversationId = (int) $payload['conversation_id'];
                    $userId = (int) $row['user_id'];
                    db_exec($db,
                        "INSERT INTO sek_message_receipt (message_id, user_id, delivered_at) "
                        . "SELECT message_id, :user_id, (now() AT TIME ZONE 'UTC') FROM sek_message "
                        . "WHERE message_id = :message_id AND sender_user_id <> :user_id "
                        . "ON CONFLICT (message_id, user_id) DO UPDATE "
                        . "SET delivered_at = COALESCE(sek_message_receipt.delivered_at, EXCLUDED.delivered_at)",
                        array(':user_id' => $userId, ':message_id' => $messageId));
                    publish_ws($config, $conversationId, 'messages.delivered', array(
                        'message_ids' => array($messageId),
                        'user_id' => $userId,
                    ), $userId);
                }
                continue;
            }

            $body = $send['body'];
            $invalidToken = $send['status'] === 404 || stripos($body, 'UNREGISTERED') !== FALSE;
            if ($invalidToken) {
                db_exec($db,
                    "UPDATE sek_push_queue SET status = 'skipped', attempts = attempts + 1, "
                    . "last_error = 'invalid_token' WHERE queue_id = :id", array(':id' => $queueId));
                if (!empty($row['device_id'])) {
                    db_exec($db, "UPDATE sek_device SET push_token = NULL WHERE device_id = :id",
                        array(':id' => (int) $row['device_id']));
                }
                continue;
            }
            if ($send['status'] === 400 && stripos($body, 'INVALID_ARGUMENT') !== FALSE) {
                db_exec($db,
                    "UPDATE sek_push_queue SET status = 'failed', attempts = attempts + 1, "
                    . "last_error = :error WHERE queue_id = :id",
                    array(':error' => mb_substr(trim($body), 0, 255), ':id' => $queueId));
                continue;
            }

            $attempts = (int) $row['attempts'] + 1;
            $status = $attempts >= 5 ? 'failed' : 'pending';
            $delay = min(3600, 60 * (2 ** min(6, $attempts)));
            $errorText = mb_substr(trim(($send['error'] !== '' ? $send['error'] : $body)), 0, 255);
            db_exec($db,
                "UPDATE sek_push_queue SET status = :status, attempts = :attempts, last_error = :error, "
                . "next_attempt_at = (now() AT TIME ZONE 'UTC') + (:delay * interval '1 second') WHERE queue_id = :id",
                array(':status' => $status, ':attempts' => $attempts, ':error' => $errorText,
                      ':delay' => $delay, ':id' => $queueId));
        }
        $db = NULL;
    } catch (Throwable $error) {
        log_line('worker error: ' . $error->getMessage());
    }
    sleep($config['poll']);
}
