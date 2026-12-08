-- Delivery fee stored on marketplace orders so the courier broadcast can carry
-- the amount the customer accepted at checkout.
ALTER TABLE "sek_order"
    ADD COLUMN IF NOT EXISTS "delivery_fee" numeric(14,2) NOT NULL DEFAULT 0;
