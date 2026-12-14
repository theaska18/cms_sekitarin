ALTER TABLE "sek_delivery_zone" ADD COLUMN IF NOT EXISTS "country_name" varchar(120) NOT NULL DEFAULT '', ADD COLUMN IF NOT EXISTS "currency_code" varchar(3) NOT NULL DEFAULT 'IDR';

UPDATE "sek_delivery_zone" SET "country_name" = 'Indonesia', "currency_code" = 'IDR' WHERE "country_code" = 'ID' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'ID', '', '', 'Indonesia', 'IDR', 5000, 2500, 0.5, 5000, 50000, 500, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'ID' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Malaysia', "currency_code" = 'MYR' WHERE "country_code" = 'MY' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'MY', '', '', 'Malaysia', 'MYR', 3, 1.5, 0.5, 3, 30, 0.5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'MY' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Singapore', "currency_code" = 'SGD' WHERE "country_code" = 'SG' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'SG', '', '', 'Singapore', 'SGD', 4, 1.8, 0.5, 4, 30, 0.5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'SG' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Thailand', "currency_code" = 'THB' WHERE "country_code" = 'TH' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'TH', '', '', 'Thailand', 'THB', 35, 15, 0.5, 35, 300, 5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'TH' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Vietnam', "currency_code" = 'VND' WHERE "country_code" = 'VN' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'VN', '', '', 'Vietnam', 'VND', 15000, 7000, 0.5, 15000, 100000, 1000, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'VN' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Philippines', "currency_code" = 'PHP' WHERE "country_code" = 'PH' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'PH', '', '', 'Philippines', 'PHP', 40, 18, 0.5, 40, 300, 5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'PH' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'India', "currency_code" = 'INR' WHERE "country_code" = 'IN' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'IN', '', '', 'India', 'INR', 40, 15, 0.5, 40, 300, 5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'IN' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'China', "currency_code" = 'CNY' WHERE "country_code" = 'CN' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'CN', '', '', 'China', 'CNY', 8, 3, 0.5, 8, 60, 1, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'CN' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Taiwan', "currency_code" = 'TWD' WHERE "country_code" = 'TW' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'TW', '', '', 'Taiwan', 'TWD', 40, 15, 0.5, 40, 300, 5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'TW' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Hong Kong', "currency_code" = 'HKD' WHERE "country_code" = 'HK' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'HK', '', '', 'Hong Kong', 'HKD', 25, 8, 0.5, 25, 150, 5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'HK' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Japan', "currency_code" = 'JPY' WHERE "country_code" = 'JP' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'JP', '', '', 'Japan', 'JPY', 300, 120, 0.5, 300, 2000, 50, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'JP' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'South Korea', "currency_code" = 'KRW' WHERE "country_code" = 'KR' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'KR', '', '', 'South Korea', 'KRW', 3000, 1200, 0.5, 3000, 20000, 500, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'KR' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Saudi Arabia', "currency_code" = 'SAR' WHERE "country_code" = 'SA' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'SA', '', '', 'Saudi Arabia', 'SAR', 10, 4, 0.5, 10, 80, 1, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'SA' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'United Arab Emirates', "currency_code" = 'AED' WHERE "country_code" = 'AE' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'AE', '', '', 'United Arab Emirates', 'AED', 10, 4, 0.5, 10, 80, 1, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'AE' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Turkey', "currency_code" = 'TRY' WHERE "country_code" = 'TR' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'TR', '', '', 'Turkey', 'TRY', 40, 20, 0.5, 40, 300, 5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'TR' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Australia', "currency_code" = 'AUD' WHERE "country_code" = 'AU' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'AU', '', '', 'Australia', 'AUD', 6, 2.5, 0.5, 6, 50, 0.5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'AU' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'United States', "currency_code" = 'USD' WHERE "country_code" = 'US' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'US', '', '', 'United States', 'USD', 5, 2.5, 0.5, 5, 50, 0.5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'US' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Canada', "currency_code" = 'CAD' WHERE "country_code" = 'CA' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'CA', '', '', 'Canada', 'CAD', 6, 2.5, 0.5, 6, 50, 0.5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'CA' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'United Kingdom', "currency_code" = 'GBP' WHERE "country_code" = 'GB' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'GB', '', '', 'United Kingdom', 'GBP', 4, 2, 0.5, 4, 40, 0.5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'GB' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Germany', "currency_code" = 'EUR' WHERE "country_code" = 'DE' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'DE', '', '', 'Germany', 'EUR', 4, 2, 0.5, 4, 40, 0.5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'DE' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'France', "currency_code" = 'EUR' WHERE "country_code" = 'FR' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'FR', '', '', 'France', 'EUR', 4, 2, 0.5, 4, 40, 0.5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'FR' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Spain', "currency_code" = 'EUR' WHERE "country_code" = 'ES' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'ES', '', '', 'Spain', 'EUR', 4, 2, 0.5, 4, 40, 0.5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'ES' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Netherlands', "currency_code" = 'EUR' WHERE "country_code" = 'NL' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'NL', '', '', 'Netherlands', 'EUR', 4, 2, 0.5, 4, 40, 0.5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'NL' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Mexico', "currency_code" = 'MXN' WHERE "country_code" = 'MX' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'MX', '', '', 'Mexico', 'MXN', 50, 25, 0.5, 50, 400, 5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'MX' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Brazil', "currency_code" = 'BRL' WHERE "country_code" = 'BR' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'BR', '', '', 'Brazil', 'BRL', 8, 3, 0.5, 8, 60, 1, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'BR' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Nigeria', "currency_code" = 'NGN' WHERE "country_code" = 'NG' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'NG', '', '', 'Nigeria', 'NGN', 800, 300, 0.5, 800, 6000, 50, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'NG' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'South Africa', "currency_code" = 'ZAR' WHERE "country_code" = 'ZA' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'ZA', '', '', 'South Africa', 'ZAR', 25, 10, 0.5, 25, 150, 5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'ZA' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Egypt', "currency_code" = 'EGP' WHERE "country_code" = 'EG' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'EG', '', '', 'Egypt', 'EGP', 20, 8, 0.5, 20, 120, 1, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'EG' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Pakistan', "currency_code" = 'PKR' WHERE "country_code" = 'PK' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'PK', '', '', 'Pakistan', 'PKR', 100, 40, 0.5, 100, 800, 10, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'PK' AND "region_name" = '' AND "city_name" = '');
UPDATE "sek_delivery_zone" SET "country_name" = 'Bangladesh', "currency_code" = 'BDT' WHERE "country_code" = 'BD' AND "region_name" = '' AND "city_name" = '';
INSERT INTO "sek_delivery_zone" ("country_code", "region_name", "city_name", "country_name", "currency_code", "base_fee", "per_km", "step_km", "min_fee", "max_fee", "round_to", "rush_multiplier", "is_active", "created_at", "updated_at")
SELECT 'BD', '', '', 'Bangladesh', 'BDT', 60, 25, 0.5, 60, 500, 5, 1.0, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM "sek_delivery_zone" WHERE "country_code" = 'BD' AND "region_name" = '' AND "city_name" = '');
