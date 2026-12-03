-- Auto administrative context for drawn map areas.
--
-- Filled from a reverse geocode of the polygon centre (Photon/OSM) with
-- generic international names: country, region/state, city, district. This
-- avoids Indonesian-only terms such as kecamatan/kelurahan.

ALTER TABLE `sek_area`
    ADD COLUMN `country_name` varchar(120) DEFAULT NULL AFTER `type`,
    ADD COLUMN `country_code` char(2) DEFAULT NULL AFTER `country_name`,
    ADD COLUMN `region_name` varchar(120) DEFAULT NULL AFTER `country_code`,
    ADD COLUMN `city_name` varchar(120) DEFAULT NULL AFTER `region_name`,
    ADD COLUMN `district_name` varchar(120) DEFAULT NULL AFTER `city_name`;
