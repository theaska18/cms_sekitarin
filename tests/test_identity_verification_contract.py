from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[1]
APP = ROOT / "web/application"


class IdentityVerificationContractTests(unittest.TestCase):
    def test_admin_controller_requires_menu_and_access_codes(self):
        controller = (APP / "controllers/Admin_verification.php").read_text()
        self.assertIn("has_admin_menu_code('sek_verification')", controller)
        for code in (
            "sek_verification_update",
            "sek_verification_revoke",
        ):
            self.assertIn(code, controller)
        self.assertIn("verification_approve", controller)
        self.assertIn("verification_reject", controller)
        self.assertIn("verification_revoke", controller)
        self.assertIn("verification_media", controller)

    def test_menu_manifest_publishes_verification_menu(self):
        manifest = (APP / "views/admin/menu_manifest/application.xml").read_text()
        self.assertIn('code="sek_verification"', manifest)
        self.assertIn('label_key="admin_sek_verification"', manifest)
        self.assertIn('route="/admin/application/verification"', manifest)
        for code in (
            "sek_verification_add",
            "sek_verification_update",
            "sek_verification_revoke",
        ):
            self.assertIn(f'access code="{code}"', manifest)

    def test_identity_is_unique_per_user_and_nik(self):
        migration = (ROOT / "database/migrations/20261201000100_sekitar_identity_verification.sql").read_text()
        self.assertIn("UNIQUE KEY `uk_sek_identity_user` (`user_id`)", migration)
        self.assertIn("UNIQUE KEY `uk_sek_identity_nik` (`nik_hash`)", migration)

    def test_every_account_inherits_the_owners_identity(self):
        base = (APP / "controllers/api/v1/Sek_api_base.php").read_text()
        self.assertIn("identity_status", base)
        self.assertIn("'identity_verified'", base)
        model = (APP / "models/Sek_identity_model.php").read_text()
        self.assertIn("->update('sek_account'", model)
        self.assertIn("verified_at", model)

    def test_private_documents_are_streamed_through_the_cms(self):
        controller = (APP / "controllers/Admin_verification.php").read_text()
        self.assertIn("data/sekitar-media", controller)
        self.assertIn("Cache-Control: no-store, private", controller)

    def test_media_upload_accepts_document_purpose(self):
        media = (APP / "controllers/api/v1/Sek_media.php").read_text()
        self.assertIn("'avatar', 'cover', 'post', 'chat', 'document'", media)

    def test_verification_api_requires_consent(self):
        api = (APP / "controllers/api/v1/Sek_verification.php").read_text()
        self.assertIn("consent", api)
        self.assertIn("Persetujuan pemrosesan data wajib dicentang.", api)
        self.assertIn("me/verification", (APP / "config/routes.php").read_text())
        self.assertIn("policy_version", api)

    def test_nik_is_encrypted_and_never_exposed_in_plaintext(self):
        model = (APP / "models/Sek_identity_model.php").read_text()
        self.assertIn("aes-256-gcm", model)
        self.assertIn("'nik' => NULL", model)
        self.assertIn("nik_enc", model)
        api = (APP / "controllers/api/v1/Sek_verification.php").read_text()
        self.assertNotIn("'nik_masked' => $last['nik']", api)

    def test_consent_is_recorded_with_policy_version_and_device(self):
        model = (APP / "models/Sek_identity_model.php").read_text()
        self.assertIn("'scope' => 'identity'", model)
        self.assertIn("'granted' => 1", model)
        self.assertIn("'device_id'", model)
        self.assertIn("'granted' => 0", model)

    def test_documents_are_purged_within_the_retention_window(self):
        model = (APP / "models/Sek_identity_model.php").read_text()
        self.assertIn("RETAIN_APPROVED_DAYS", model)
        self.assertIn("RETAIN_REJECTED_DAYS", model)
        self.assertIn("RETAIN_PENDING_DAYS", model)
        self.assertIn("purge_documents", model)
        maintenance = (APP / "controllers/Sek_maintenance.php").read_text()
        self.assertIn("purge", maintenance)
        self.assertIn("PHP_SAPI !== 'cli'", maintenance)

    def test_withdrawal_removes_identity_documents_and_badge(self):
        api = (APP / "controllers/api/v1/Sek_verification.php").read_text()
        self.assertIn("DELETE", api)
        self.assertIn("withdraw", api)
        model = (APP / "models/Sek_identity_model.php").read_text()
        self.assertIn("public function withdraw", model)
        self.assertIn("delete('sek_identity')", model)

    def test_media_views_are_audited(self):
        controller = (APP / "controllers/Admin_verification.php").read_text()
        self.assertIn("'media_viewed'", controller)

    def test_privacy_policy_page_is_public(self):
        pages = (APP / "controllers/Pages.php").read_text()
        self.assertIn("function privacy", pages)
        self.assertTrue((APP / "views/pages/privacy.php").exists())
        self.assertIn("$route['privacy']", (APP / "config/routes.php").read_text())


if __name__ == "__main__":
    unittest.main()
