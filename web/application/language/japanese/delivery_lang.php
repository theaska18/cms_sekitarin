<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_delivery_fee_heading'] = '配送料';
$lang['delivery_intro'] = '配送料はOSRMルート距離からシステムがAIなしで計算します。特別ゾーンは「エリア」メニューの特別配送料を使用します。';
$lang['delivery_title'] = '一般配送料';
$lang['delivery_formula_note'] = '計算式：基本料金 +（ステップごとに切り上げたルート距離 × 1km料金）、その後最小/最大で制限し切り上げます。';
$lang['delivery_base_fee'] = '基本料金';
$lang['delivery_per_km'] = '1km料金';
$lang['delivery_step_km'] = '距離ステップ（km）';
$lang['delivery_min_fee'] = '最低料金';
$lang['delivery_max_fee'] = '最高料金';
$lang['delivery_round_to'] = '切り上げ単位';
$lang['delivery_rush_multiplier'] = '混雑時間の倍率';
$lang['delivery_rush_hint'] = '1未満は無効、1超は提供者のタイムゾーンで06:00–09:00と16:00–19:30に適用されます。特別ゾーンは固定料金のままです。';
$lang['delivery_areas_title'] = '特別ゾーン（エリア）';
$lang['delivery_areas_hint'] = '特別料金のある有効エリアは、目的地がそのポリゴン内にある場合に固定料金を使用します。';
$lang['delivery_areas_empty'] = '特別配送料が設定されたエリアはまだありません。';
$lang['delivery_area_fee'] = '特別料金';
$lang['delivery_manage_areas'] = 'エリアを管理';
$lang['delivery_edit'] = '編集';
$lang['delivery_save'] = '設定を保存';
$lang['delivery_saved'] = '配送料設定を保存しました。';
$lang['delivery_save_failed'] = '設定を保存できませんでした。';
$lang['delivery_error_numbers'] = '有効な正の数を入力してください。';
$lang['delivery_error_range'] = '最低料金は最高料金を超えられません。';
$lang['delivery_error_rush'] = '倍率は1から5の間で指定してください。';
