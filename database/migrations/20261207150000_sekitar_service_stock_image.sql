-- Optional stock tracking and image for business catalog items.
ALTER TABLE "sek_service"
    ADD COLUMN IF NOT EXISTS "track_stock" smallint NOT NULL DEFAULT 0;
ALTER TABLE "sek_service"
    ADD COLUMN IF NOT EXISTS "stock_quantity" integer;
ALTER TABLE "sek_service"
    ADD COLUMN IF NOT EXISTS "image_media_id" bigint;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint WHERE conname = 'fk_sek_service_image_media'
    ) THEN
        ALTER TABLE "sek_service"
            ADD CONSTRAINT "fk_sek_service_image_media"
            FOREIGN KEY ("image_media_id") REFERENCES "sek_media" ("media_id")
            ON UPDATE CASCADE ON DELETE SET NULL;
    END IF;
END $$;
