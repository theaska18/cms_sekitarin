ALTER TABLE "sek_chat_order"
    ALTER COLUMN "driver_price" TYPE bigint USING ROUND("driver_price")::bigint,
    ALTER COLUMN "requester_price" TYPE bigint USING ROUND("requester_price")::bigint,
    ALTER COLUMN "platform_fee" TYPE bigint USING ROUND("platform_fee")::bigint;
ALTER TABLE "sek_broadcast_job"
    ALTER COLUMN "platform_fee" TYPE bigint USING ROUND("platform_fee")::bigint;
ALTER TABLE "sek_payment"
    ALTER COLUMN "amount" TYPE bigint USING ROUND("amount")::bigint,
    ALTER COLUMN "fee" TYPE bigint USING ROUND("fee")::bigint;
ALTER TABLE "sek_payment_event"
    ALTER COLUMN "amount" TYPE bigint USING ROUND("amount")::bigint;
ALTER TABLE "sek_payout"
    ALTER COLUMN "amount" TYPE bigint USING ROUND("amount")::bigint,
    ALTER COLUMN "fee" TYPE bigint USING ROUND("fee")::bigint;
ALTER TABLE "sek_payout_item"
    ALTER COLUMN "amount" TYPE bigint USING ROUND("amount")::bigint;
ALTER TABLE "sek_invoice"
    ALTER COLUMN "amount" TYPE bigint USING ROUND("amount")::bigint;
