-- Preserve the pre-discount unit price so order receipts can show discounts.
ALTER TABLE "sek_order_item"
    ADD COLUMN IF NOT EXISTS "original_price" numeric(14,2) DEFAULT NULL;
UPDATE "sek_order_item" oi
SET "original_price" = s."price"
FROM "sek_service" s
WHERE oi."service_id" = s."service_id"
  AND oi."original_price" IS NULL
  AND oi."price" < s."price";
