-- Per-outlet price, discount, and stock overrides (products/services).
CREATE TABLE IF NOT EXISTS "sek_service_outlet" (
  "service_id" bigint NOT NULL,
  "outlet_id" bigint NOT NULL,
  "price" numeric(14,2),
  "discount_price" numeric(14,2),
  "stock_quantity" integer,
  "updated_at" timestamp(0) NOT NULL,
  PRIMARY KEY ("service_id", "outlet_id")
);
CREATE INDEX IF NOT EXISTS "sek_service_outlet_outlet_idx" ON "sek_service_outlet" ("outlet_id");
