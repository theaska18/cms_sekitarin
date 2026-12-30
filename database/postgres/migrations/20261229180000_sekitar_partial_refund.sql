-- Partial refund requests on order disputes.
ALTER TABLE "sek_order_dispute" ADD COLUMN IF NOT EXISTS "requested_refund_amount" numeric(14,2);
