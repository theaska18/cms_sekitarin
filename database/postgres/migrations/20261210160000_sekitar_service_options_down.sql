ALTER TABLE "sek_order_item" DROP COLUMN IF EXISTS "options_text";
DROP TABLE IF EXISTS "sek_service_option";
ALTER TABLE "sek_service"
  DROP COLUMN IF EXISTS "available_days",
  DROP COLUMN IF EXISTS "available_from",
  DROP COLUMN IF EXISTS "available_to";
