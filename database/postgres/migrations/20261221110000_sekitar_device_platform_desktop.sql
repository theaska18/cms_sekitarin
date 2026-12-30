-- Allow native desktop clients (macOS, Windows, Linux) in sek_device.
ALTER TABLE sek_device DROP CONSTRAINT IF EXISTS sek_device_platform_check;
ALTER TABLE sek_device
    ADD CONSTRAINT sek_device_platform_check CHECK (platform IN ('ios', 'android', 'web', 'macos', 'windows', 'linux'));
