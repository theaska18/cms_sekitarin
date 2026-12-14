<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_delivery_fee_heading'] = 'Liefergebühr';
$lang['delivery_intro'] = 'Die Liefergebühr wird vom System aus der OSRM-Routendistanz ohne KI berechnet. Sonderzonen nutzen die besondere Liefergebühr im Menü Bereiche.';
$lang['delivery_title'] = 'Allgemeine Liefergebühr';
$lang['delivery_formula_note'] = 'Formel: Grundgebühr + (Routendistanz je Schritt aufgerundet × Gebühr pro km), dann auf Min/Max begrenzt und aufgerundet.';
$lang['delivery_base_fee'] = 'Grundgebühr';
$lang['delivery_per_km'] = 'Gebühr pro km';
$lang['delivery_step_km'] = 'Distanzschritt (km)';
$lang['delivery_min_fee'] = 'Mindestgebühr';
$lang['delivery_max_fee'] = 'Höchstgebühr';
$lang['delivery_round_to'] = 'Aufrunden auf';
$lang['delivery_rush_multiplier'] = 'Stoßzeit-Multiplikator';
$lang['delivery_rush_hint'] = 'Ein Multiplikator unter 1 ist aus; über 1 gilt er zwischen 06:00–09:00 und 16:00–19:30 in der Zeitzone des Anbieters. Sonderzonen behalten ihre Festgebühr.';
$lang['delivery_areas_title'] = 'Sonderzonen (Bereiche)';
$lang['delivery_areas_hint'] = 'Aktive Bereiche mit besonderer Gebühr nutzen diese Festgebühr, wenn der Zielpunkt in ihrem Polygon liegt.';
$lang['delivery_areas_empty'] = 'Noch kein Bereich mit besonderer Liefergebühr.';
$lang['delivery_area_fee'] = 'Besondere Gebühr';
$lang['delivery_manage_areas'] = 'Bereiche verwalten';
$lang['delivery_edit'] = 'Bearbeiten';
$lang['delivery_save'] = 'Konfiguration speichern';
$lang['delivery_saved'] = 'Liefergebühr-Konfiguration gespeichert.';
$lang['delivery_save_failed'] = 'Konfiguration konnte nicht gespeichert werden.';
$lang['delivery_error_numbers'] = 'Werte müssen gültige positive Zahlen sein.';
$lang['delivery_error_range'] = 'Minimum darf nicht größer als Maximum sein.';
$lang['delivery_error_rush'] = 'Multiplikator muss zwischen 1 und 5 liegen.';
