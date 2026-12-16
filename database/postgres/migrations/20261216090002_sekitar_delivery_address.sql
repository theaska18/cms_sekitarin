CREATE TABLE IF NOT EXISTS "sek_delivery_address" (
  "address_id" bigserial PRIMARY KEY,
  "user_id" bigint NOT NULL,
  "label" varchar(120) DEFAULT NULL,
  "address" varchar(255) NOT NULL,
  "lat" numeric(10,7) NOT NULL,
  "lng" numeric(10,7) NOT NULL,
  "used_at" timestamp(0) NOT NULL DEFAULT (now() AT TIME ZONE 'utc'),
  "created_at" timestamp(0) NOT NULL DEFAULT (now() AT TIME ZONE 'utc')
);
CREATE INDEX IF NOT EXISTS "idx_sek_delivery_address_user"
  ON "sek_delivery_address" ("user_id", "used_at" DESC);
