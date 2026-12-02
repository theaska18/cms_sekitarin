from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[1]
APP = ROOT / "web/application"
MIGRATIONS = ROOT / "database/migrations"


class ReviewsReplyContractTests(unittest.TestCase):
    def test_review_routes_exist(self):
        routes = (APP / "config/routes.php").read_text()
        self.assertIn(
            "$route['api/v1/accounts/(:num)/reviews'] = "
            "'api/v1/sek_reviews/index/$1';",
            routes,
        )
        self.assertIn(
            "$route['api/v1/reviews/(:num)/reply'] = "
            "'api/v1/sek_reviews/reply/$1';",
            routes,
        )

    def test_reply_requires_business_owner_or_manager(self):
        controller = (APP / "controllers/api/v1/Sek_reviews.php").read_text()
        self.assertIn("public function reply($review_id = 0)", controller)
        self.assertIn("array('owner', 'manager')", controller)
        self.assertIn("reply_body", controller)

    def test_migration_adds_reply_columns(self):
        sql = (MIGRATIONS / "20261202000200_sekitar_review_reply.sql").read_text()
        self.assertIn("`reply_body`", sql)
        self.assertIn("`replied_at`", sql)
        self.assertIn("`replied_by`", sql)


if __name__ == "__main__":
    unittest.main()
