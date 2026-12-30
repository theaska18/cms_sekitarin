-- Allow catalog/product images (purpose=service) in sek_media.
ALTER TABLE sek_media MODIFY COLUMN purpose ENUM('avatar', 'cover', 'post', 'chat', 'document', 'service') NOT NULL;
