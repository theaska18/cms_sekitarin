from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[1]
POSTS = ROOT / "web/application/controllers/api/v1/Sek_posts.php"


class FeedDistanceContractTests(unittest.TestCase):
    def test_nearby_distance_is_never_rounded_to_zero(self):
        source = POSTS.read_text()
        self.assertIn("$meters = max(1, (int) round($distance));", source)
        self.assertIn("'feed_source' => 'nearby'", source)
        self.assertIn("'distance_m' => $meters", source)


if __name__ == "__main__":
    unittest.main()
