from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[1]
APP = ROOT / "web/application"


class NotificationI18nContractTests(unittest.TestCase):
    def setUp(self):
        self.i18n = (APP / "libraries/Sek_i18n.php").read_text()
        self.notifier = (APP / "libraries/Sek_notifier.php").read_text()
        self.auth = (APP / "controllers/api/v1/Sek_auth.php").read_text()
        self.me = (APP / "controllers/api/v1/Sek_me.php").read_text()

    def test_user_locale_is_stored_and_synced(self):
        self.assertIn("sync_locale", self.auth)
        self.assertIn("sync_locale", self.me)
        self.assertIn("from_header", self.auth)
        migration = (
            ROOT / "database/postgres/migrations/20261208120000_sekitar_user_locale.sql"
        ).read_text()
        self.assertIn('ADD COLUMN IF NOT EXISTS "locale"', migration)

    def test_notifier_localizes_every_notification(self):
        self.assertIn("localize($lang, $type, $title, $body, $data)", self.notifier)
        self.assertIn("aggregated_title($lang, $type, $actors)", self.notifier)
        self.assertIn("user_locale($user_id)", self.notifier)

    def test_rejection_codes_have_reason_text(self):
        for code in (
            "blurry",
            "mismatch",
            "not_owner",
            "duplicate",
            "ai_rejected",
            "consent_withdrawn",
            "revoked",
            "other",
        ):
            self.assertIn("'" + code + "' =>", self.i18n)
        self.assertIn("public function reason($lang, $code)", self.i18n)

    def test_rejection_notifications_pass_the_code(self):
        admin = (APP / "controllers/Admin_verification.php").read_text()
        worker = (APP / "controllers/Sek_ai_worker.php").read_text()
        self.assertIn("'reject_code' =>", admin)
        self.assertIn("'reject_code' =>", worker)
        verification = (APP / "controllers/api/v1/Sek_verification.php").read_text()
        self.assertIn("$localized_reason", verification)


class ServiceUpdateContractTests(unittest.TestCase):
    def test_empty_unit_falls_back_to_item(self):
        services = (APP / "controllers/api/v1/Sek_services.php").read_text()
        self.assertIn("$fields['unit'] = $value !== '' ? $value : 'item';", services)
        self.assertIn("'Layanan gagal disimpan.'", services)
        model = (APP / "models/Sek_order_model.php").read_text()
        self.assertIn("&& (string) $data['unit'] !== ''", model)


if __name__ == "__main__":
    unittest.main()
