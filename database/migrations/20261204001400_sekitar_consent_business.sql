ALTER TABLE `sek_consent`
    MODIFY `scope` enum('location','notifications','marketing','identity','business') NOT NULL;
