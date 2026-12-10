ALTER TABLE "sek_service"
  ADD COLUMN IF NOT EXISTS "category" varchar(40),
  ADD COLUMN IF NOT EXISTS "sku" varchar(60),
  ADD COLUMN IF NOT EXISTS "weight_grams" integer;
