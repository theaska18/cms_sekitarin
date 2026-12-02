from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[1]
APP = ROOT / "web/application"


class AccountReportsContractTests(unittest.TestCase):
    def test_report_route_and_menu_are_registered(self):
        routes = (APP / "config/routes.php").read_text()
        self.assertIn(
            "$route['admin/application/reports'] = 'admin_reports/reports_index';",
            routes,
        )
        self.assertIn(
            "$route['admin/application/reports/(:num)/block'] = "
            "'admin_reports/reports_block/$1';",
            routes,
        )
        manifest = (APP / "views/admin/menu_manifest/application.xml").read_text()
        self.assertIn('code="sek_reports"', manifest)
        self.assertIn('code="sek_reports_update"', manifest)

    def test_blocking_suspends_owner_and_revokes_devices(self):
        controller = (APP / "controllers/Admin_reports.php").read_text()
        self.assertIn("update('sek_user', array('status' => $status))", controller)
        self.assertIn("update('sek_device', array('revoked_at'", controller)
        self.assertIn("'suspended'", controller)

    def test_suspended_accounts_are_rejected_by_the_api(self):
        base = (APP / "controllers/api/v1/Sek_api_base.php").read_text()
        self.assertIn("'account_inactive'", base)
        self.assertIn("(string) $account['status'] !== 'active'", base)


if __name__ == "__main__":
    unittest.main()
