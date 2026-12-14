<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_ai_config_heading'] = 'KI-Konfiguration';
$lang['sek_ai_config_description'] = 'Verbinden Sie einen OpenAI-kompatiblen KI-Anbieter, damit neue Identitätsanträge automatisch geprüft werden.';
$lang['sek_ai_config_focus'] = 'Anbieter-URL, API-Schlüssel, Modell und der Schalter für die automatische Prüfung.';
$lang['ai_intro'] = 'Identitätsanträge können direkt nach dem Absenden von der KI geprüft werden. Ist sie deaktiviert, nicht konfiguriert oder fehlerhaft, bleibt der Antrag in der manuellen Prüfung.';
$lang['ai_provider_title'] = 'KI-Anbieter';
$lang['ai_provider_hint'] = 'Verwenden Sie einen OpenAI-kompatiblen chat-completions-Endpunkt. Basis-URL oder vollständige /chat/completions-URL eingeben.';
$lang['ai_api_url'] = 'API-URL';
$lang['ai_api_url_hint'] = 'Basis-URL oder vollständiger Endpunkt.';
$lang['ai_api_key'] = 'API-Schlüssel';
$lang['ai_api_key_hint'] = 'Der Schlüssel wird verschlüsselt gespeichert und nie vollständig angezeigt.';
$lang['ai_api_key_keep'] = 'Leer lassen, um den gespeicherten Schlüssel zu behalten.';
$lang['ai_api_key_missing'] = 'Noch kein Schlüssel gespeichert.';
$lang['ai_model'] = 'Modell';
$lang['ai_model_hint'] = 'Modellname wie vom Anbieter verlangt.';
$lang['ai_model_custom'] = 'Modellnamen eingeben oder Vorschlag wählen.';
$lang['ai_verify_toggle'] = 'Neue Identitätsanträge mit KI prüfen';
$lang['ai_verify_hint'] = 'Ausgeschaltet warten alle Anträge auf manuelle Prüfung.';
$lang['ai_save'] = 'Konfiguration speichern';
$lang['ai_test'] = 'Verbindung testen';
$lang['ai_test_hint'] = 'Erst speichern, dann testen. Der Test nutzt den gespeicherten Schlüssel.';
$lang['ai_last_check'] = 'Letzter Test';
$lang['ai_never'] = 'Noch nicht getestet';
$lang['ai_enabled_badge'] = 'KI-Prüfung aktiv';
$lang['ai_disabled_badge'] = 'KI-Prüfung inaktiv';
$lang['ai_fallback_note'] = 'Scheitert die KI-Anfrage, läuft sie ab oder ist die Antwort unklar, bleibt der Antrag zur manuellen Prüfung.';
$lang['ai_status_saved'] = 'KI-Konfiguration gespeichert.';
$lang['ai_status_save_failed'] = 'KI-Konfiguration konnte nicht gespeichert werden.';
$lang['ai_status_test_ok'] = 'Verbindungstest erfolgreich.';
$lang['ai_status_test_failed'] = 'Verbindungstest fehlgeschlagen.';
$lang['ai_error_api_url_invalid'] = 'Die API-URL muss mit http:// oder https:// beginnen.';
$lang['ai_error_api_url_required'] = 'API-URL ist erforderlich, wenn die KI-Prüfung aktiv ist.';
$lang['ai_error_model_required'] = 'Modell ist erforderlich, wenn die KI-Prüfung aktiv ist.';
$lang['ai_error_api_key_required'] = 'API-Schlüssel ist erforderlich, wenn die KI-Prüfung aktiv ist.';
$lang['ai_redirect_note'] = 'Speichern oder Testen lädt diese Seite neu.';
$lang['ai_confidence_note'] = 'Automatisch genehmigt wird nur bei sicherer Antwort; unklare Ergebnisse gehen in die manuelle Prüfung.';

$lang['ai_provider_vendor'] = 'Anbieter';
$lang['ai_vendor_custom'] = 'Benutzerdefiniert / andere';
$lang['ai_vendor_hint'] = 'Anbieter wählen, um die API-URL automatisch zu füllen. „Benutzerdefiniert“ für eine andere OpenAI-kompatible URL.';
$lang['ai_vendor_url_hint'] = 'Bei bekanntem Anbieter automatisch gefüllt; nur bei Benutzerdefiniert oder Ollama editierbar.';
$lang['ai_vision_warning'] = 'Die Identitätsprüfung benötigt ein bildfähiges Modell (image_url). Textmodelle schlagen fehl und fallen auf die manuelle Prüfung zurück.';

$lang['ai_load_models'] = 'Modelle von der API laden';
$lang['ai_models_loading'] = 'Modelle werden geladen…';
$lang['ai_models_loaded_suffix'] = 'Modelle gefunden.';
$lang['ai_models_error'] = 'Modelle konnten nicht geladen werden.';

$lang['ai_model_select_placeholder'] = 'Modell wählen';
$lang['ai_model_custom_option'] = 'Andere / manuell eingeben…';

$lang['ai_price_title'] = 'KI-Startpreis für Bestellungen';
$lang['ai_price_toggle'] = 'KI den Startpreis vorschlagen lassen';
$lang['ai_price_hint'] = 'Beim Weiter zur Bestellprüfung füllt die KI den Startpreis anhand von Entfernung, Dauer, Gelände, Stadt und Land. Der Besteller kann ihn ändern.';
$lang['ai_price_note'] = 'Verwendet denselben Anbieter und dasselbe Modell oben. Ist die KI aus oder schlägt fehl, nutzt die App eine einfache Entfernungsschätzung.';

$lang['ai_route_title'] = 'Streckendistanz und Dauer';
$lang['ai_route_hint'] = 'Bestellungen berechnen Distanz und Dauer auf dem Server, damit eine App keine kurze Fahrt vortäuschen kann. Leer lassen, um den öffentlichen OSRM-Server zu nutzen.';
$lang['ai_route_url'] = 'Routing-Server (OSRM-Basis-URL)';
$lang['ai_route_note'] = 'Ein eigener OSRM-Server vermeidet das Limit des öffentlichen Servers. Ist der Router nicht erreichbar, nutzt das Backend eine Luftlinien-Schätzung.';

$lang['ai_place_title'] = 'Gebietsnamen-Prüfung';
$lang['ai_place_hint'] = 'Bevor die KI ein Gebiet umbenennt oder archiviert, prüft der Worker den Namen bei Kartenquellen.';
$lang['ai_place_provider'] = 'Kartenquelle';
$lang['ai_place_osm'] = 'OpenStreetMap';
$lang['ai_place_google'] = 'Google Places';
$lang['ai_place_foursquare'] = 'Foursquare';
$lang['ai_place_key'] = 'Karten-API-Schlüssel';
$lang['ai_place_key_hint'] = 'Leer lassen, um den Schlüssel zu behalten. OSM braucht keinen Schlüssel.';
$lang['ai_delivery_title'] = 'Liefergebühr (System, ohne KI)';
$lang['ai_delivery_hint'] = 'Allgemeine Tarifberechnung aus der Routendistanz: Grundgebühr + (Distanz je Schritt aufgerundet × Gebühr pro km), mit Min/Max und Rundung. Keine KI. Sonderzonen nutzen das Feld „Besondere Liefergebühr“ im Menü Bereiche.';
$lang['ai_delivery_base_fee'] = 'Grundgebühr';
$lang['ai_delivery_per_km'] = 'Gebühr pro km';
$lang['ai_delivery_step_km'] = 'Distanzschritt (km)';
$lang['ai_delivery_min_fee'] = 'Mindestgebühr';
$lang['ai_delivery_max_fee'] = 'Höchstgebühr';
$lang['ai_delivery_round_to'] = 'Aufrunden auf';
$lang['ai_delivery_rush_multiplier'] = 'Stoßzeit-Multiplikator';
$lang['ai_delivery_rush_hint'] = 'Werte unter 1 gelten als aus; Werte über 1 multiplizieren die Gebühr zwischen 06:00–09:00 und 16:00–19:30 in der Zeitzone des Anbieters. Sonderzonen behalten ihre Festgebühr.';
$lang['ai_error_delivery_numbers'] = 'Liefergebühren müssen gültige positive Zahlen sein.';
$lang['ai_error_delivery_range'] = 'Die Mindestgebühr darf nicht größer als die Höchstgebühr sein.';
$lang['ai_error_delivery_rush'] = 'Der Multiplikator muss zwischen 1 und 5 liegen.';
