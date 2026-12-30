from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[1]
APP = ROOT / "web/application"
ROUTES = (APP / "config/routes.php").read_text()
BROADCAST = (APP / "controllers/api/v1/Sek_broadcast.php").read_text()
ORDERS = (APP / "controllers/api/v1/Sek_orders.php").read_text()
MODEL = (APP / "models/Sek_order_model.php").read_text()
BROADCAST_MODEL = (APP / "models/Sek_broadcast_model.php").read_text()


class BroadcastContractTests(unittest.TestCase):
    def test_routes_are_registered(self):
        for route in (
            "api/v1/broadcast/nearby",
            "api/v1/broadcast/mine",
            "api/v1/broadcast/(:num)/hold",
            "api/v1/broadcast/(:num)/release",
            "api/v1/broadcast/(:num)/accept",
            "api/v1/broadcast/(:num)/status",
        ):
            self.assertIn(route, ROUTES)

    def test_hold_is_atomic_and_expires(self):
        self.assertIn("hold_expires_at", BROADCAST)
        self.assertIn("time() + 60", BROADCAST)
        self.assertIn("affected_rows() < 1", BROADCAST)
        self.assertIn("'job_taken'", BROADCAST)
        self.assertIn("'hold_expired'", BROADCAST)

    def test_only_driver_accounts_and_one_hold(self):
        self.assertIn("'driver_mobil', 'driver_motor', 'kurir_makanan'", BROADCAST)
        self.assertIn("'hold_exists'", BROADCAST)
        self.assertIn("'driver_busy'", BROADCAST)

    def test_single_holder_and_single_active_driver(self):
        self.assertIn("WHERE job_id = ? AND status = ? AND expires_at > ?", BROADCAST)
        self.assertIn("WHERE job_id = ? AND status = ? AND held_by_user_id = ?", BROADCAST)
        migration = (
            ROOT
            / "database/postgres/migrations/20261208210000_sekitar_broadcast_single_driver.sql"
        ).read_text()
        self.assertIn('"sek_broadcast_job_one_holder"', migration)
        self.assertIn('"sek_broadcast_job_one_active_driver"', migration)

    def test_warung_can_request_courier_for_delivery_order(self):
        self.assertIn("function order_courier", BROADCAST)
        self.assertIn("create_order_courier", BROADCAST)
        self.assertIn("'kind' => 'delivery'", BROADCAST_MODEL)
        self.assertIn("'order_id' => (int) $order_id", BROADCAST_MODEL)
        self.assertIn("orders/(:num)/courier", ROUTES)


class OrderFlowContractTests(unittest.TestCase):
    def test_discounted_price_is_charged(self):
        self.assertIn("$discount = isset($service['discount_price'])", ORDERS)
        self.assertIn("$price = $discount;", ORDERS)

    def test_stock_is_checked_decremented_and_restored(self):
        self.assertIn("'stock_insufficient'", ORDERS)
        self.assertIn("stock_quantity = stock_quantity - ?", ORDERS)
        self.assertIn("private function restock_order", ORDERS)
        self.assertIn("stock_quantity = stock_quantity + ?", ORDERS)

    def test_delivery_fee_is_computed_and_added_to_total(self):
        self.assertIn("delivery_fee", ORDERS)
        self.assertIn("sek_delivery_zone", ORDERS)
        self.assertIn("reverse_geocode", ORDERS)
        self.assertIn("source = 'zone'", ORDERS)
        self.assertIn("2500", ORDERS)
        self.assertIn("$delivery_fee = isset($data['delivery_fee'])", MODEL)
        self.assertIn("'delivery_fee' => $delivery_fee,", MODEL)
        self.assertIn(
            "'total' => round(max(0.0, $subtotal - $discount_total - $loyalty_discount + $delivery_fee), 2)",
            MODEL,
        )

    def test_provider_rejection_uses_reason_codes(self):
        self.assertIn("function reject", ORDERS)
        self.assertIn("out_of_stock", ORDERS)
        self.assertIn("'cancel_code' => $code", ORDERS)
        self.assertIn("orders/(:num)/reject", ROUTES)

    def test_pending_orders_expire_after_three_minutes(self):
        self.assertIn("expire_pending_orders", ORDERS)
        self.assertIn("time() - 180", ORDERS)
        self.assertIn("'reject_code' => 'timeout'", ORDERS)

    def test_order_payload_exposes_fee_and_courier(self):
        self.assertIn("'delivery_fee' =>", ORDERS)
        self.assertIn("'courier' => $this->courier_payload", ORDERS)


class OrderTrackingMigrationTests(unittest.TestCase):
    def test_delivery_fee_and_cancel_code_migrations_exist(self):
        fee = (
            ROOT / "database/postgres/migrations/20261208170000_sekitar_order_delivery_fee.sql"
        ).read_text()
        cancel = (
            ROOT / "database/postgres/migrations/20261208180000_sekitar_order_cancel_code.sql"
        ).read_text()
        self.assertIn('"delivery_fee"', fee)
        self.assertIn('"cancel_code"', cancel)


if __name__ == "__main__":
    unittest.main()
