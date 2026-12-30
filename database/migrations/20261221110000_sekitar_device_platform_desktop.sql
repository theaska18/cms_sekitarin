-- Allow native desktop clients (macOS, Windows, Linux) in sek_device.
ALTER TABLE sek_device MODIFY COLUMN platform ENUM('ios', 'android', 'web', 'macos', 'windows', 'linux') NOT NULL;
