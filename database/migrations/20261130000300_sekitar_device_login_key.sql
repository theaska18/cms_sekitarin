-- Long-lived, per user+device login key so a saved account can sign in again
-- without a password. It is independent of the access/refresh session, which
-- is revoked when the same user signs in on another device.
ALTER TABLE `sek_device`
    ADD COLUMN `login_key_hash` char(64) DEFAULT NULL AFTER `refresh_token_hash`,
    ADD KEY `idx_sek_device_login_key` (`login_key_hash`);
