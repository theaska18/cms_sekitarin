import pathlib
import unittest

ROOT = pathlib.Path(__file__).resolve().parent.parent


class FollowContractTest(unittest.TestCase):
    def test_migrations_create_follow_table(self):
        for rel in (
            'database/migrations/20261216050000_sekitar_follows.sql',
            'database/postgres/migrations/20261216050000_sekitar_follows.sql',
        ):
            text = (ROOT / rel).read_text(encoding='utf-8')
            self.assertIn('sek_follow', text)
            self.assertIn('follower_account_id', text)
            self.assertIn('following_account_id', text)

    def test_follow_routes_and_handlers_exist(self):
        routes = (ROOT / 'web/application/config/routes.php').read_text(encoding='utf-8')
        self.assertIn("accounts/(:num)/follow", routes)
        accounts = (ROOT / 'web/application/controllers/api/v1/Sek_accounts.php').read_text(encoding='utf-8')
        self.assertIn('public function follow(', accounts)
        self.assertIn('attach_follow_info', accounts)
        self.assertIn('public function followers(', accounts)
        self.assertIn('public function following(', accounts)
        self.assertIn('accounts/(:num)/followers', routes)
        self.assertIn('accounts/(:num)/following', routes)
        self.assertIn('next_offset', accounts)
        self.assertIn('offset', accounts)
        model = (ROOT / 'web/application/models/Sek_account_model.php').read_text(encoding='utf-8')
        self.assertIn('LOWER(a.display_name)', model)
        self.assertIn("'q'", accounts)

    def test_feed_and_live_include_following(self):
        posts = (ROOT / 'web/application/controllers/api/v1/Sek_posts.php').read_text(encoding='utf-8')
        self.assertIn('following_account_ids_for_user', posts)
        self.assertIn("'feed_source' => 'following'", posts)
        live = (ROOT / 'web/application/controllers/api/v1/Sek_live.php').read_text(encoding='utf-8')
        self.assertIn('is_following_host', live)
        self.assertIn("'distance_m'", live)
        self.assertIn("'is_following'", live)


if __name__ == '__main__':
    unittest.main()
