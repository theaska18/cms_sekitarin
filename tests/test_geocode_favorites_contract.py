from pathlib import Path
import unittest

ROOT = Path(__file__).resolve().parents[1]
APP = ROOT / "web/application"
MIGRATIONS = ROOT / "database/migrations"


class GeocodeFavoritesContractTests(unittest.TestCase):
    def test_routes_expose_geocode_and_favorite_places(self):
        routes = (APP / "config/routes.php").read_text()
        self.assertIn(
            "$route['api/v1/geocode/search'] = 'api/v1/sek_geocode/search';", routes
        )
        self.assertIn(
            "$route['api/v1/geocode/reverse'] = 'api/v1/sek_geocode/reverse';", routes
        )
        self.assertIn(
            "$route['api/v1/me/favorite-places'] = 'api/v1/sek_favorites/index';",
            routes,
        )
        self.assertIn(
            "$route['api/v1/me/favorite-places/(:num)'] = "
            "'api/v1/sek_favorites/show/$1';",
            routes,
        )

    def test_geocode_controller_requires_auth_and_caches_upstream_results(self):
        geocode = (APP / "controllers/api/v1/Sek_geocode.php").read_text()
        self.assertIn("require_auth()", geocode)
        self.assertIn("photon.komoot.io", geocode)
        self.assertIn("User-Agent: Sekitarin", geocode)
        self.assertIn("sek_geocode_cache", geocode)
        self.assertIn("expires_at >", geocode)
        self.assertIn("mb_strlen($query) < 3", geocode)
        self.assertIn("$fetch_limit = $country !== '' ? 30 : 10;", geocode)
        self.assertIn("rank_country", geocode)
        self.assertIn("'country_code' => $country_code", geocode)
        self.assertIn("round((float) $lat, 4)", geocode)

    def test_favorite_places_are_scoped_to_the_authenticated_user(self):
        favorites = (APP / "controllers/api/v1/Sek_favorites.php").read_text()
        self.assertIn("require_auth()", favorites)
        self.assertIn("'user_id' => $this->api_auth->user_id()", favorites)
        self.assertIn("where('user_id', $this->api_auth->user_id())", favorites)
        self.assertIn("mb_strlen($name) > 80", favorites)

    def test_migration_creates_cache_and_favorites_tables(self):
        migration = (
            MIGRATIONS / "20261201000700_sekitar_geocode_favorites.sql"
        ).read_text()
        self.assertIn("CREATE TABLE `sek_geocode_cache`", migration)
        self.assertIn("CREATE TABLE `sek_favorite_place`", migration)
        self.assertIn("`user_id` bigint unsigned NOT NULL", migration)
        self.assertIn("REFERENCES `sek_user` (`user_id`)", migration)
        self.assertIn("ON DELETE CASCADE", migration)


if __name__ == "__main__":
    unittest.main()
