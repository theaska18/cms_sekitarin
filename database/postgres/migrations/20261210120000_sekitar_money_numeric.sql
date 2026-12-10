-- Store money with cents for multi-currency support.
-- Existing IDR values are integers; numeric(18,2) keeps them unchanged.
ALTER TABLE "sek_chat_order"
    ALTER COLUMN "driver_price" TYPE numeric(18,2) USING "driver_price"::numeric(18,2),
    ALTER COLUMN "requester_price" TYPE numeric(18,2) USING "requester_price"::numeric(18,2),
    ALTER COLUMN "platform_fee" TYPE numeric(18,2) USING "platform_fee"::numeric(18,2);

ALTER TABLE "sek_broadcast_job"
    ALTER COLUMN "platform_fee" TYPE numeric(18,2) USING "platform_fee"::numeric(18,2);

ALTER TABLE "sek_payment"
    ALTER COLUMN "amount" TYPE numeric(18,2) USING "amount"::numeric(18,2),
    ALTER COLUMN "fee" TYPE numeric(18,2) USING "fee"::numeric(18,2);

ALTER TABLE "sek_payment_event"
    ALTER COLUMN "amount" TYPE numeric(18,2) USING "amount"::numeric(18,2);

ALTER TABLE "sek_payout"
    ALTER COLUMN "amount" TYPE numeric(18,2) USING "amount"::numeric(18,2),
    ALTER COLUMN "fee" TYPE numeric(18,2) USING "fee"::numeric(18,2);

ALTER TABLE "sek_payout_item"
    ALTER COLUMN "amount" TYPE numeric(18,2) USING "amount"::numeric(18,2);

ALTER TABLE "sek_invoice"
    ALTER COLUMN "amount" TYPE numeric(18,2) USING "amount"::numeric(18,2);
