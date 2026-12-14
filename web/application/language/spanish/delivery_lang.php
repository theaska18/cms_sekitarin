<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_delivery_fee_heading'] = 'Tarifa de envío';
$lang['delivery_intro'] = 'La tarifa de envío se calcula en el sistema según la distancia de ruta OSRM sin IA. Las zonas especiales usan la tarifa especial en el menú Áreas.';
$lang['delivery_title'] = 'Tarifa general de envío';
$lang['delivery_formula_note'] = 'Fórmula: tarifa base + (distancia de ruta redondeada hacia arriba por paso × tarifa por km), luego limitada a mín/máx y redondeada.';
$lang['delivery_base_fee'] = 'Tarifa base';
$lang['delivery_per_km'] = 'Tarifa por km';
$lang['delivery_step_km'] = 'Paso de distancia (km)';
$lang['delivery_min_fee'] = 'Tarifa mínima';
$lang['delivery_max_fee'] = 'Tarifa máxima';
$lang['delivery_round_to'] = 'Redondear hacia arriba a';
$lang['delivery_rush_multiplier'] = 'Multiplicador hora punta';
$lang['delivery_rush_hint'] = 'Un multiplicador menor que 1 está desactivado; mayor que 1 se aplica de 06:00 a 09:00 y de 16:00 a 19:30 en la zona horaria del proveedor. Las zonas especiales mantienen su tarifa fija.';
$lang['delivery_areas_title'] = 'Zonas especiales (Áreas)';
$lang['delivery_areas_hint'] = 'Las áreas activas con tarifa especial usan esa tarifa fija si el destino está dentro de su polígono.';
$lang['delivery_areas_empty'] = 'Aún no hay áreas con tarifa especial.';
$lang['delivery_area_fee'] = 'Tarifa especial';
$lang['delivery_manage_areas'] = 'Gestionar áreas';
$lang['delivery_edit'] = 'Editar';
$lang['delivery_save'] = 'Guardar configuración';
$lang['delivery_saved'] = 'Configuración de tarifa guardada.';
$lang['delivery_save_failed'] = 'No se pudo guardar la configuración.';
$lang['delivery_error_numbers'] = 'Los valores deben ser números positivos válidos.';
$lang['delivery_error_range'] = 'La tarifa mínima no puede ser mayor que la máxima.';
$lang['delivery_error_rush'] = 'El multiplicador debe estar entre 1 y 5.';
