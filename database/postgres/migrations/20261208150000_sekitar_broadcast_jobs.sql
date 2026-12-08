-- Broadcast jobs: ride/delivery requests visible to nearby drivers.
-- A driver can "hold" a job for a few seconds before committing, and can
-- release it back to the broadcast pool.
CREATE TABLE IF NOT EXISTS "sek_broadcast_job" (
    "job_id" bigserial PRIMARY KEY,
    "kind" varchar(16) NOT NULL DEFAULT 'ride',
    "order_id" bigint,
    "requester_user_id" bigint NOT NULL,
    "requester_account_id" bigint,
    "pickup_label" varchar(255),
    "pickup_lat" double precision NOT NULL,
    "pickup_lng" double precision NOT NULL,
    "drop_label" varchar(255),
    "drop_lat" double precision NOT NULL,
    "drop_lng" double precision NOT NULL,
    "distance_m" integer NOT NULL DEFAULT 0,
    "duration_s" integer NOT NULL DEFAULT 0,
    "price" numeric(14,2),
    "currency_code" char(3) NOT NULL DEFAULT 'IDR',
    "status" varchar(16) NOT NULL DEFAULT 'mencari',
    "held_by_user_id" bigint,
    "held_by_account_id" bigint,
    "hold_expires_at" timestamp(0) without time zone,
    "driver_user_id" bigint,
    "driver_account_id" bigint,
    "broadcast_round" smallint NOT NULL DEFAULT 1,
    "expires_at" timestamp(0) without time zone NOT NULL,
    "picked_at" timestamp(0) without time zone,
    "completed_at" timestamp(0) without time zone,
    "cancel_code" varchar(32),
    "created_at" timestamp(0) without time zone NOT NULL,
    "updated_at" timestamp(0) without time zone NOT NULL
);

CREATE INDEX IF NOT EXISTS "sek_broadcast_job_status_idx"
    ON "sek_broadcast_job" ("status", "expires_at");
CREATE INDEX IF NOT EXISTS "sek_broadcast_job_driver_idx"
    ON "sek_broadcast_job" ("driver_user_id", "status");
CREATE INDEX IF NOT EXISTS "sek_broadcast_job_hold_idx"
    ON "sek_broadcast_job" ("held_by_user_id", "status");
