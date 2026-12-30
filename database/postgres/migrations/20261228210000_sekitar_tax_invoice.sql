-- Business invoice/tax identity for tax invoice documents.
ALTER TABLE "sek_account" ADD COLUMN IF NOT EXISTS "invoice_prefix" varchar(20) NOT NULL DEFAULT 'INV';
ALTER TABLE "sek_account" ADD COLUMN IF NOT EXISTS "tax_id" varchar(40);
