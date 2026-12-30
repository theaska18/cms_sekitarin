CREATE TABLE IF NOT EXISTS "sek_link_preview" (
  "url_hash" varchar(64) PRIMARY KEY,
  "url" varchar(2048) NOT NULL,
  "status" varchar(8) NOT NULL DEFAULT 'ok',
  "title" varchar(300),
  "description" varchar(1000),
  "image_url" varchar(2048),
  "site_name" varchar(200),
  "fetched_at" timestamp(0) NOT NULL,
  "expires_at" timestamp(0) NOT NULL
);
CREATE INDEX IF NOT EXISTS "idx_sek_link_preview_expires" ON "sek_link_preview" ("expires_at");
