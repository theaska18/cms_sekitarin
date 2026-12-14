<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_ai_config_heading'] = 'AI configuration';
$lang['sek_ai_config_description'] = 'Connect an OpenAI-compatible AI provider so new identity submissions can be verified automatically.';
$lang['sek_ai_config_focus'] = 'Provider URL, API key, model, and the automatic verification switch.';
$lang['ai_intro'] = 'Identity verification can be reviewed by AI as soon as it is submitted. If the provider is disabled, not configured, or returns an error, the submission stays in the manual review queue.';
$lang['ai_provider_title'] = 'AI provider';
$lang['ai_provider_hint'] = 'Use an OpenAI-compatible chat completions endpoint. Enter the base URL (for example https://api.openai.com/v1) or the full /chat/completions URL.';
$lang['ai_api_url'] = 'API URL';
$lang['ai_api_url_hint'] = 'Base URL or full chat completions endpoint.';
$lang['ai_api_key'] = 'API key';
$lang['ai_api_key_hint'] = 'The key is stored encrypted and never shown again in full.';
$lang['ai_api_key_keep'] = 'Leave blank to keep the saved key.';
$lang['ai_api_key_missing'] = 'No key saved yet.';
$lang['ai_model'] = 'Model';
$lang['ai_model_hint'] = 'Model name exactly as required by the provider (for example gpt-4o-mini).';
$lang['ai_model_custom'] = 'Type a model name or pick a suggestion.';
$lang['ai_verify_toggle'] = 'Verify new identity submissions with AI';
$lang['ai_verify_hint'] = 'When off, every submission waits for manual review.';
$lang['ai_save'] = 'Save configuration';
$lang['ai_test'] = 'Test connection';
$lang['ai_test_hint'] = 'Save first, then test. The test uses the saved key.';
$lang['ai_last_check'] = 'Last test';
$lang['ai_never'] = 'Never tested';
$lang['ai_enabled_badge'] = 'AI verification on';
$lang['ai_disabled_badge'] = 'AI verification off';
$lang['ai_fallback_note'] = 'If the AI request fails, times out, or returns an unclear answer, the submission is left pending for manual review.';
$lang['ai_status_saved'] = 'AI configuration saved.';
$lang['ai_status_save_failed'] = 'AI configuration could not be saved.';
$lang['ai_status_test_ok'] = 'Connection test succeeded.';
$lang['ai_status_test_failed'] = 'Connection test failed.';
$lang['ai_error_api_url_invalid'] = 'The API URL must start with http:// or https://.';
$lang['ai_error_api_url_required'] = 'API URL is required when AI verification is enabled.';
$lang['ai_error_model_required'] = 'Model is required when AI verification is enabled.';
$lang['ai_error_api_key_required'] = 'API key is required when AI verification is enabled.';
$lang['ai_redirect_note'] = 'Saving or testing reloads this page.';
$lang['ai_confidence_note'] = 'A submission is approved automatically only when the model is confident; unclear results go to manual review.';

$lang['ai_provider_vendor'] = 'Vendor';
$lang['ai_vendor_custom'] = 'Custom / other';
$lang['ai_vendor_hint'] = 'Choose a vendor to fill the API URL automatically. Pick Custom to enter another OpenAI-compatible URL.';
$lang['ai_vendor_url_hint'] = 'Filled automatically for a known vendor; editable only for Custom or Ollama.';
$lang['ai_vision_warning'] = 'Identity verification needs a vision-capable model that accepts image_url content. Text-only models will fail and fall back to manual review.';

$lang['ai_load_models'] = 'Load models from API';
$lang['ai_models_loading'] = 'Loading models…';
$lang['ai_models_loaded_suffix'] = 'models found.';
$lang['ai_models_error'] = 'Could not load models.';

$lang['ai_model_select_placeholder'] = 'Select a model';
$lang['ai_model_custom_option'] = 'Other / type manually…';

$lang['ai_price_title'] = 'AI initial order price';
$lang['ai_price_toggle'] = 'Let AI suggest the initial order price';
$lang['ai_price_hint'] = 'When the requester continues to the order review, AI fills the initial price from distance, duration, terrain, city and country. The requester can still change it.';
$lang['ai_price_note'] = 'Uses the same provider and model above. If AI is off or fails, the app uses a basic distance estimate.';

$lang['ai_route_title'] = 'Route distance and duration';
$lang['ai_route_hint'] = 'Orders compute distance and duration on the server so a client cannot fake a short trip. Leave blank to use the public OSRM server.';
$lang['ai_route_url'] = 'Routing server (OSRM base URL)';
$lang['ai_route_note'] = 'Self-hosting OSRM avoids the public server rate limit. If the router is unreachable the backend falls back to a straight-line estimate.';

$lang['ai_place_title'] = 'Area name verification';
$lang['ai_place_hint'] = 'Before AI renames or archives an area, the worker checks the name against map sources.';
$lang['ai_place_provider'] = 'Map source';
$lang['ai_place_osm'] = 'OpenStreetMap (Photon/Nominatim)';
$lang['ai_place_google'] = 'Google Places';
$lang['ai_place_foursquare'] = 'Foursquare';
$lang['ai_place_key'] = 'Map API key (Google/Foursquare)';
$lang['ai_place_key_hint'] = 'Leave blank to keep the saved key. OSM needs no key.';
$lang['ai_delivery_title'] = 'Delivery fee (system, no AI)';
$lang['ai_delivery_hint'] = 'General tariff from route distance: base fee + (distance rounded up per step × fee per km), with min/max and rounding. No AI is used. Special zones use the "Special delivery fee" field on the Areas menu.';
$lang['ai_delivery_base_fee'] = 'Base fee';
$lang['ai_delivery_per_km'] = 'Fee per km';
$lang['ai_delivery_step_km'] = 'Distance step (km)';
$lang['ai_delivery_min_fee'] = 'Minimum fee';
$lang['ai_delivery_max_fee'] = 'Maximum fee';
$lang['ai_delivery_round_to'] = 'Round up to';
$lang['ai_delivery_rush_multiplier'] = 'Rush-hour multiplier';
$lang['ai_delivery_rush_hint'] = 'Values below 1 are treated as off; values above 1 multiply the fee during 06.00–09.00 and 16.00–19.30 in the provider timezone. Special zones keep their flat fee.';
$lang['ai_error_delivery_numbers'] = 'Delivery fee values must be valid positive numbers.';
$lang['ai_error_delivery_range'] = 'Minimum delivery fee cannot be greater than the maximum fee.';
$lang['ai_error_delivery_rush'] = 'Rush-hour multiplier must be between 1 and 5.';
