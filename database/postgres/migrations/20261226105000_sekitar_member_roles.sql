ALTER TABLE "sek_account_member" DROP CONSTRAINT IF EXISTS "sek_account_member_role_check";
ALTER TABLE "sek_account_member" ADD CONSTRAINT "sek_account_member_role_check"
  CHECK ("role" IN ('owner', 'manager', 'staff', 'cashier', 'courier'));
