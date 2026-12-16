from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[1]
APP = ROOT / "web/application"


class FeedLiveAudienceContractTests(unittest.TestCase):
    def test_contacts_expand_to_all_accounts_of_saved_owner(self):
        model = (APP / "models/Sek_account_model.php").read_text()
        self.assertIn("function contact_account_ids_expanded($user_id)", model)
        self.assertIn("->where_in('user_id', $owner_ids)", model)
        self.assertIn("->where('status', 'active')", model)

    def test_post_feed_uses_contacts_following_and_nearby_only(self):
        posts = (APP / "controllers/api/v1/Sek_posts.php").read_text()
        self.assertIn("contact_account_ids_expanded($this->api_auth->user_id())", posts)
        self.assertIn("following_account_ids_for_user($this->api_auth->user_id())", posts)
        self.assertIn("nearby_account_distances($lat, $lng, $radius, 500)", posts)
        self.assertNotIn("public_account_ids()", posts)

    def test_live_list_uses_same_audience_as_post_feed(self):
        live = (APP / "controllers/api/v1/Sek_live.php").read_text()
        self.assertIn("contact_account_ids_expanded($user_id)", live)
        self.assertIn("following_account_ids_for_user($user_id)", live)
        self.assertIn("nearby_account_distances($lat, $lng, 2000, 500)", live)
        self.assertIn("live_audience_account_ids($distances)", live)
        self.assertIn("->where_in('host_account_id', $audience)", live)
        self.assertNotIn("is_contact_between", live)


if __name__ == "__main__":
    unittest.main()
