from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[1]
APP = ROOT / "web/application"


class PostPromoContractTests(unittest.TestCase):
    def test_create_forces_no_promo_for_personal_accounts(self):
        posts = (APP / "controllers/api/v1/Sek_posts.php").read_text()
        create = posts.split("$post_id = $this->sek_post_model->create(")[0]
        self.assertIn("if ((string) $account['type_code'] === 'personal')", create)
        self.assertIn("$is_promo = FALSE;", create)
        self.assertIn("$promo_text = NULL;", create)

    def test_update_forces_no_promo_when_post_belongs_to_personal_account(self):
        posts = (APP / "controllers/api/v1/Sek_posts.php").read_text()
        update = posts.split("$this->sek_post_model->update(")[0]
        self.assertIn("$post_account = $this->sek_account_model->find((int) $post['account_id']);", update)
        self.assertIn("(string) $post_account['type_code'] === 'personal'", update)


if __name__ == "__main__":
    unittest.main()
