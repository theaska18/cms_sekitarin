-- Rename therapist type to massage and add an on-call service type.
UPDATE "sek_account_type"
SET "label_id" = 'Terapis / Pijat',
    "label_en" = 'Therapist / Massage',
    "icon" = 'self_improvement'
WHERE "type_code" = 'terapis';

INSERT INTO "sek_account_type"
    ("type_code", "label_id", "label_en", "icon", "allows_presence", "allows_services", "sort_order", "is_active")
VALUES
    ('jasa_panggilan', 'Jasa Panggilan', 'On-call service', 'home_repair_service', 1, 1, 75, 1)
ON CONFLICT ("type_code") DO NOTHING;
