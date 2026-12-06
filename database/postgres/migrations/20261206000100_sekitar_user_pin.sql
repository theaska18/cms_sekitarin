ALTER TABLE "sek_user"
    ADD COLUMN IF NOT EXISTS "pin_hash" varchar(255) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS "pin_set_at" timestamp(0) without time zone DEFAULT NULL;
