-- Per-call token that lets the callee device acknowledge "ringing" (the
-- incoming notification is visible) even from the FCM background isolate,
-- which has no API access token.
ALTER TABLE `sek_call`
    ADD COLUMN `ring_token` char(64) DEFAULT NULL AFTER `room`;
