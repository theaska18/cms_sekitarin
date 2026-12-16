CREATE TABLE IF NOT EXISTS "sek_follow" (
  "follower_account_id" bigint NOT NULL,
  "following_account_id" bigint NOT NULL,
  "created_at" timestamp(0) NOT NULL DEFAULT (now() AT TIME ZONE 'utc'),
  PRIMARY KEY ("follower_account_id", "following_account_id"),
  CHECK ("follower_account_id" <> "following_account_id")
);

CREATE INDEX IF NOT EXISTS "idx_sek_follow_following"
  ON "sek_follow" ("following_account_id");

ALTER TABLE "sek_follow"
  ADD CONSTRAINT "fk_sek_follow_follower" FOREIGN KEY ("follower_account_id")
  REFERENCES "sek_account" ("account_id") ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE "sek_follow"
  ADD CONSTRAINT "fk_sek_follow_following" FOREIGN KEY ("following_account_id")
  REFERENCES "sek_account" ("account_id") ON DELETE CASCADE ON UPDATE CASCADE;
