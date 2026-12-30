-- Allow catalog/product images (purpose=service) in sek_media.
ALTER TABLE sek_media DROP CONSTRAINT IF EXISTS sek_media_purpose_check;
ALTER TABLE sek_media
    ADD CONSTRAINT sek_media_purpose_check CHECK (purpose IN ('avatar', 'cover', 'post', 'chat', 'document', 'service'));
