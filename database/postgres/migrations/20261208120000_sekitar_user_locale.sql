-- Preferred language per user so notifications and push messages follow the
-- language picked in the app. Existing users keep Indonesian until their app
-- sends Accept-Language again (login, refresh, or /me).
ALTER TABLE "sek_user"
    ADD COLUMN IF NOT EXISTS "locale" varchar(8) NOT NULL DEFAULT 'id';
