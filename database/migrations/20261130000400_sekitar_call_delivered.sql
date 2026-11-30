-- Marks when the callee device actually received the incoming call so the
-- caller can show "Memanggil" (not delivered) vs "Berdering" (delivered).
ALTER TABLE `sek_call`
    ADD COLUMN `delivered_at` datetime DEFAULT NULL AFTER `answered_at`;
