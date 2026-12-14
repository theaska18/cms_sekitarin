<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_delivery_fee_heading'] = '配送费';
$lang['delivery_intro'] = '配送费由系统根据 OSRM 路线距离计算，不使用 AI。特殊区域使用“区域”菜单中的特殊配送费。';
$lang['delivery_title'] = '通用配送费';
$lang['delivery_formula_note'] = '公式：基础费 +（按步长向上取整的路线距离 × 每公里费率），然后限制在最低/最高之间并向上取整。';
$lang['delivery_base_fee'] = '基础费';
$lang['delivery_per_km'] = '每公里费率';
$lang['delivery_step_km'] = '距离步长（km）';
$lang['delivery_min_fee'] = '最低费用';
$lang['delivery_max_fee'] = '最高费用';
$lang['delivery_round_to'] = '向上取整到';
$lang['delivery_rush_multiplier'] = '高峰时段倍率';
$lang['delivery_rush_hint'] = '小于 1 视为关闭；大于 1 会在提供方时区的 06:00–09:00 和 16:00–19:30 应用。特殊区域保持固定费用。';
$lang['delivery_areas_title'] = '特殊区域（区域）';
$lang['delivery_areas_hint'] = '设有特殊费用的启用区域在该区域多边形内使用固定费用。';
$lang['delivery_areas_empty'] = '尚无设置特殊配送费的区域。';
$lang['delivery_area_fee'] = '特殊费用';
$lang['delivery_manage_areas'] = '管理区域';
$lang['delivery_edit'] = '编辑';
$lang['delivery_save'] = '保存配置';
$lang['delivery_saved'] = '配送费配置已保存。';
$lang['delivery_save_failed'] = '无法保存配送费配置。';
$lang['delivery_error_numbers'] = '数值必须为有效的正数。';
$lang['delivery_error_range'] = '最低费用不能高于最高费用。';
$lang['delivery_error_rush'] = '倍率必须在 1 到 5 之间。';
