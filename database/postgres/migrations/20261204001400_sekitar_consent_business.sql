ALTER TABLE "sek_consent" DROP CONSTRAINT IF EXISTS "sek_consent_scope_check";
ALTER TABLE "sek_consent" ADD CONSTRAINT "sek_consent_scope_check"
    CHECK ("scope" IN ('location', 'notifications', 'marketing', 'identity', 'business'));
