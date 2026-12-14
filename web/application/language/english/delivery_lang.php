<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_delivery_fee_heading'] = 'Delivery fee';
$lang['delivery_intro'] = 'Delivery fees are calculated by the system from the OSRM route distance without AI. Special zones use the "Special delivery fee" override on the Areas menu.';
$lang['delivery_title'] = 'General delivery tariff';
$lang['delivery_formula_note'] = 'Formula: base fee + (route distance rounded up per step × fee per km), then clamped to min/max and rounded up.';
$lang['delivery_base_fee'] = 'Base fee';
$lang['delivery_per_km'] = 'Fee per km';
$lang['delivery_step_km'] = 'Distance step (km)';
$lang['delivery_min_fee'] = 'Minimum fee';
$lang['delivery_max_fee'] = 'Maximum fee';
$lang['delivery_round_to'] = 'Round up to';
$lang['delivery_rush_multiplier'] = 'Rush-hour multiplier';
$lang['delivery_rush_hint'] = 'Rush-hour multiplier below 1 is treated as off; values above 1 apply during 06.00–09.00 and 16.00–19.30 in the provider timezone. Special zones keep their flat fee.';
$lang['delivery_areas_title'] = 'Special zones (Areas)';
$lang['delivery_areas_hint'] = 'Active areas with a special fee use that flat fee when the destination point is inside their polygon.';
$lang['delivery_areas_empty'] = 'No area has a special delivery fee yet.';
$lang['delivery_area_fee'] = 'Special fee';
$lang['delivery_manage_areas'] = 'Manage areas';
$lang['delivery_edit'] = 'Edit';
$lang['delivery_save'] = 'Save configuration';
$lang['delivery_saved'] = 'Delivery fee configuration saved.';
$lang['delivery_save_failed'] = 'Delivery fee configuration could not be saved.';
$lang['delivery_error_numbers'] = 'Delivery fee values must be valid positive numbers.';
$lang['delivery_error_range'] = 'Minimum fee cannot be greater than the maximum fee.';
$lang['delivery_error_rush'] = 'Rush-hour multiplier must be between 1 and 5.';
