CREATE TABLE IF NOT EXISTS sek_qr_login (
    qr_id VARCHAR(64) PRIMARY KEY,
    claim_hash VARCHAR(64) NOT NULL,
    approve_hash VARCHAR(64) NOT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'pending',
    user_id BIGINT NULL,
    active_account_id BIGINT NULL,
    device_uuid VARCHAR(64) NOT NULL,
    platform VARCHAR(16) NOT NULL DEFAULT 'web',
    app_version VARCHAR(32) NULL,
    user_agent VARCHAR(255) NULL,
    ip_address VARCHAR(64) NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT (NOW() AT TIME ZONE 'UTC'),
    expires_at TIMESTAMP WITHOUT TIME ZONE NOT NULL,
    approved_at TIMESTAMP WITHOUT TIME ZONE NULL,
    consumed_at TIMESTAMP WITHOUT TIME ZONE NULL
);
CREATE INDEX IF NOT EXISTS idx_sek_qr_login_expires ON sek_qr_login (expires_at);
