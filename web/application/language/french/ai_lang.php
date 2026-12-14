<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_ai_config_heading'] = 'Configuration IA';
$lang['sek_ai_config_description'] = 'Connectez un fournisseur IA compatible OpenAI pour vérifier automatiquement les nouvelles demandes d\'identité.';
$lang['sek_ai_config_focus'] = 'URL du fournisseur, clé API, modèle et activation de la vérification automatique.';
$lang['ai_intro'] = 'La vérification d\'identité peut être examinée par l\'IA dès l\'envoi. Si elle est désactivée, non configurée ou en erreur, la demande reste en revue manuelle.';
$lang['ai_provider_title'] = 'Fournisseur IA';
$lang['ai_provider_hint'] = 'Utilisez un point de terminaison chat completions compatible OpenAI. Saisissez l\'URL de base ou l\'URL /chat/completions complète.';
$lang['ai_api_url'] = 'URL API';
$lang['ai_api_url_hint'] = 'URL de base ou point de terminaison complet.';
$lang['ai_api_key'] = 'Clé API';
$lang['ai_api_key_hint'] = 'La clé est stockée chiffrée et ne sera plus affichée en entier.';
$lang['ai_api_key_keep'] = 'Laissez vide pour conserver la clé enregistrée.';
$lang['ai_api_key_missing'] = 'Aucune clé enregistrée.';
$lang['ai_model'] = 'Modèle';
$lang['ai_model_hint'] = 'Nom du modèle requis par le fournisseur.';
$lang['ai_model_custom'] = 'Saisissez un modèle ou choisissez une suggestion.';
$lang['ai_verify_toggle'] = 'Vérifier les nouvelles demandes d\'identité avec l\'IA';
$lang['ai_verify_hint'] = 'Désactivé, chaque demande attend une revue manuelle.';
$lang['ai_save'] = 'Enregistrer';
$lang['ai_test'] = 'Tester la connexion';
$lang['ai_test_hint'] = 'Enregistrez d\'abord, puis testez. Le test utilise la clé enregistrée.';
$lang['ai_last_check'] = 'Dernier test';
$lang['ai_never'] = 'Jamais testé';
$lang['ai_enabled_badge'] = 'Vérification IA activée';
$lang['ai_disabled_badge'] = 'Vérification IA désactivée';
$lang['ai_fallback_note'] = 'Si la requête IA échoue, expire ou répond de façon ambiguë, la demande reste en revue manuelle.';
$lang['ai_status_saved'] = 'Configuration IA enregistrée.';
$lang['ai_status_save_failed'] = 'Impossible d\'enregistrer la configuration IA.';
$lang['ai_status_test_ok'] = 'Test de connexion réussi.';
$lang['ai_status_test_failed'] = 'Test de connexion échoué.';
$lang['ai_error_api_url_invalid'] = 'L\'URL API doit commencer par http:// ou https://.';
$lang['ai_error_api_url_required'] = 'L\'URL API est requise lorsque la vérification IA est activée.';
$lang['ai_error_model_required'] = 'Le modèle est requis lorsque la vérification IA est activée.';
$lang['ai_error_api_key_required'] = 'La clé API est requise lorsque la vérification IA est activée.';
$lang['ai_redirect_note'] = 'Enregistrer ou tester recharge cette page.';
$lang['ai_confidence_note'] = 'Une demande n\'est approuvée automatiquement que si le modèle est sûr ; les résultats ambigus vont en revue manuelle.';

$lang['ai_provider_vendor'] = 'Fournisseur';
$lang['ai_vendor_custom'] = 'Personnalisé / autre';
$lang['ai_vendor_hint'] = 'Choisissez un fournisseur pour remplir l\'URL API automatiquement. Choisissez Personnalisé pour une autre URL compatible OpenAI.';
$lang['ai_vendor_url_hint'] = 'Rempli automatiquement pour un fournisseur connu ; modifiable uniquement pour Personnalisé ou Ollama.';
$lang['ai_vision_warning'] = 'La vérification d\'identité nécessite un modèle capable de lire les images (image_url). Les modèles texte échoueront et passeront en revue manuelle.';

$lang['ai_load_models'] = 'Charger les modèles depuis l\'API';
$lang['ai_models_loading'] = 'Chargement des modèles…';
$lang['ai_models_loaded_suffix'] = 'modèles trouvés.';
$lang['ai_models_error'] = 'Impossible de charger les modèles.';

$lang['ai_model_select_placeholder'] = 'Choisir un modèle';
$lang['ai_model_custom_option'] = 'Autre / saisir manuellement…';

$lang['ai_price_title'] = 'Prix initial de commande par IA';
$lang['ai_price_toggle'] = 'Laisser l\'IA suggérer le prix initial';
$lang['ai_price_hint'] = 'Lors du passage à la vérification, l\'IA remplit le prix initial selon la distance, la durée, le terrain, la ville et le pays. Le demandeur peut le modifier.';
$lang['ai_price_note'] = 'Utilise le même fournisseur et modèle ci-dessus. Si l\'IA est désactivée ou échoue, l\'application utilise une estimation de distance basique.';

$lang['ai_route_title'] = 'Distance et durée de l\'itinéraire';
$lang['ai_route_hint'] = 'Les commandes calculent la distance et la durée côté serveur afin qu\'un client ne puisse pas falsifier un trajet court. Laissez vide pour utiliser le serveur OSRM public.';
$lang['ai_route_url'] = 'Serveur d\'itinéraire (URL de base OSRM)';
$lang['ai_route_note'] = 'Héberger OSRM soi-même évite la limite du serveur public. Si le serveur est injoignable, le backend utilise une estimation en ligne droite.';

$lang['ai_place_title'] = 'Vérification du nom de zone';
$lang['ai_place_hint'] = 'Avant de renommer ou d\'archiver une zone, le worker vérifie le nom auprès de sources cartographiques.';
$lang['ai_place_provider'] = 'Source cartographique';
$lang['ai_place_osm'] = 'OpenStreetMap';
$lang['ai_place_google'] = 'Google Places';
$lang['ai_place_foursquare'] = 'Foursquare';
$lang['ai_place_key'] = 'Clé API cartographique';
$lang['ai_place_key_hint'] = 'Laissez vide pour conserver la clé. OSM ne nécessite pas de clé.';
$lang['ai_delivery_title'] = 'Frais de livraison (système, sans IA)';
$lang['ai_delivery_hint'] = 'Tarif général selon la distance d’itinéraire : frais de base + (distance arrondie au pas supérieur × tarif par km), avec min/max et arrondi. Aucune IA. Les zones spéciales utilisent le champ « Frais de livraison spéciaux » dans le menu Zones.';
$lang['ai_delivery_base_fee'] = 'Frais de base';
$lang['ai_delivery_per_km'] = 'Tarif par km';
$lang['ai_delivery_step_km'] = 'Pas de distance (km)';
$lang['ai_delivery_min_fee'] = 'Frais minimum';
$lang['ai_delivery_max_fee'] = 'Frais maximum';
$lang['ai_delivery_round_to'] = 'Arrondir au supérieur à';
$lang['ai_delivery_rush_multiplier'] = 'Multiplicateur heures de pointe';
$lang['ai_delivery_rush_hint'] = 'Une valeur inférieure à 1 est désactivée ; au-dessus de 1, elle multiplie les frais de 06h00 à 09h00 et de 16h00 à 19h30 dans le fuseau horaire du prestataire. Les zones spéciales gardent leur tarif fixe.';
$lang['ai_error_delivery_numbers'] = 'Les valeurs de frais doivent être des nombres positifs valides.';
$lang['ai_error_delivery_range'] = 'Les frais minimum ne peuvent pas dépasser les frais maximum.';
$lang['ai_error_delivery_rush'] = 'Le multiplicateur doit être compris entre 1 et 5.';
