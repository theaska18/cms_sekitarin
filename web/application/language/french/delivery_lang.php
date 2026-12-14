<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_delivery_fee_heading'] = 'Frais de livraison';
$lang['delivery_intro'] = 'Les frais de livraison sont calculés par le système selon la distance d’itinéraire OSRM, sans IA. Les zones spéciales utilisent les frais spéciaux dans le menu Zones.';
$lang['delivery_title'] = 'Tarif général de livraison';
$lang['delivery_formula_note'] = 'Formule : frais de base + (distance d’itinéraire arrondie au pas supérieur × tarif par km), puis limitée min/max et arrondie.';
$lang['delivery_base_fee'] = 'Frais de base';
$lang['delivery_per_km'] = 'Tarif par km';
$lang['delivery_step_km'] = 'Pas de distance (km)';
$lang['delivery_min_fee'] = 'Frais minimum';
$lang['delivery_max_fee'] = 'Frais maximum';
$lang['delivery_round_to'] = 'Arrondir au supérieur à';
$lang['delivery_rush_multiplier'] = 'Multiplicateur heures de pointe';
$lang['delivery_rush_hint'] = 'Un multiplicateur inférieur à 1 est désactivé ; au-dessus de 1, il s’applique de 06h00 à 09h00 et de 16h00 à 19h30 dans le fuseau du prestataire. Les zones spéciales gardent leur tarif fixe.';
$lang['delivery_areas_title'] = 'Zones spéciales (Zones)';
$lang['delivery_areas_hint'] = 'Les zones actives avec des frais spéciaux utilisent ce tarif fixe si le point de destination est dans leur polygone.';
$lang['delivery_areas_empty'] = 'Aucune zone n’a encore de frais spéciaux.';
$lang['delivery_area_fee'] = 'Frais spéciaux';
$lang['delivery_manage_areas'] = 'Gérer les zones';
$lang['delivery_edit'] = 'Modifier';
$lang['delivery_save'] = 'Enregistrer la configuration';
$lang['delivery_saved'] = 'Configuration des frais enregistrée.';
$lang['delivery_save_failed'] = 'Impossible d’enregistrer la configuration.';
$lang['delivery_error_numbers'] = 'Les valeurs doivent être des nombres positifs valides.';
$lang['delivery_error_range'] = 'Le minimum ne peut pas dépasser le maximum.';
$lang['delivery_error_rush'] = 'Le multiplicateur doit être entre 1 et 5.';
