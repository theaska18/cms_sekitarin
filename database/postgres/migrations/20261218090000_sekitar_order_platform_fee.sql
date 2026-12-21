-- Platform commission for marketplace (warung/jasa) orders, computed on completion.
ALTER TABLE "sek_order"
    ADD COLUMN IF NOT EXISTS "platform_fee" numeric(18,2) NOT NULL DEFAULT 0;
