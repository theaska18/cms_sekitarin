from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[1]
APP = ROOT / "web/application"
MIGRATIONS = ROOT / "database/migrations"


class ChatOrdersContractTests(unittest.TestCase):
    def test_order_routes_exist(self):
        routes = (APP / "config/routes.php").read_text()
        self.assertIn(
            "$route['api/v1/conversations/(:num)/chat-orders'] = "
            "'api/v1/sek_chat_orders/index/$1';",
            routes,
        )
        for action in ('offer', 'counter', 'accept', 'cancel', 'finish'):
            self.assertIn(f"/{action}']", routes)

    def test_driver_busy_guard_and_owner_only_actions(self):
        controller = (APP / "controllers/api/v1/Sek_chat_orders.php").read_text()
        self.assertIn("'driver_busy'", controller)
        self.assertIn("Driver sedang menangani order aktif.", controller)
        self.assertIn("is_driver_type", controller)
        self.assertIn("request_cancel", controller)
        self.assertIn("approve_cancel", controller)

    def test_migration_creates_orders_and_currency(self):
        sql = (MIGRATIONS / "20261202000300_sekitar_chat_orders.sql").read_text()
        self.assertIn("CREATE TABLE `sek_chat_order`", sql)
        self.assertIn("`currency_code`", sql)
        self.assertIn("`requester_price`", sql)
        self.assertIn("`price_locked`", sql)


if __name__ == "__main__":
    unittest.main()
