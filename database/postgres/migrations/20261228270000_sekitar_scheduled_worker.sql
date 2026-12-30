-- Allow the 'sending' claim state used when dispatching scheduled messages.
ALTER TABLE "sek_scheduled_message" DROP CONSTRAINT IF EXISTS "sek_scheduled_message_status_check";
ALTER TABLE "sek_scheduled_message" ADD CONSTRAINT "sek_scheduled_message_status_check"
  CHECK (status::text = ANY (ARRAY['pending'::character varying, 'sending'::character varying, 'sent'::character varying, 'cancelled'::character varying]::text[]));
