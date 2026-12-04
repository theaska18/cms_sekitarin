-- Allow identity verification with a driver license (SIM) as an alternative
-- to the e-KTP. The document number is stored in the existing encrypted NIK
-- fields; document_type distinguishes the two.
ALTER TABLE `sek_verification`
    ADD COLUMN `document_type` varchar(16) NOT NULL DEFAULT 'ktp' AFTER `status`;
ALTER TABLE `sek_identity`
    ADD COLUMN `document_type` varchar(16) NOT NULL DEFAULT 'ktp' AFTER `nik_masked`;
