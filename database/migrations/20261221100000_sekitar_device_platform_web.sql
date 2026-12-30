-- Allow web sessions (QR login / browser) in sek_device.
ALTER TABLE sek_device MODIFY COLUMN platform ENUM('ios', 'android', 'web') NOT NULL;
