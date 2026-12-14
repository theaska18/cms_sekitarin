<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_delivery_fee_heading'] = '배송비';
$lang['delivery_intro'] = '배송비는 OSRM 경로 거리로 시스템이 AI 없이 계산합니다. 특별 구역은 영역 메뉴의 특별 배송비를 사용합니다.';
$lang['delivery_title'] = '일반 배송 요금';
$lang['delivery_formula_note'] = '계산식: 기본요금 + (단계별 올림 경로 거리 × km당 요금), 이후 최소/최대 제한 및 올림.';
$lang['delivery_base_fee'] = '기본요금';
$lang['delivery_per_km'] = 'km당 요금';
$lang['delivery_step_km'] = '거리 단위(km)';
$lang['delivery_min_fee'] = '최소 배송비';
$lang['delivery_max_fee'] = '최대 배송비';
$lang['delivery_round_to'] = '올림 단위';
$lang['delivery_rush_multiplier'] = '혼잡 시간 배율';
$lang['delivery_rush_hint'] = '1 미만은 꺼짐이며, 1 초과는 제공자 시간대 기준 06:00–09:00 및 16:00–19:30에 적용됩니다. 특별 구역은 고정 요금을 유지합니다.';
$lang['delivery_areas_title'] = '특별 구역 (영역)';
$lang['delivery_areas_hint'] = '특별 요금이 있는 활성 영역은 목적지가 해당 다각형 안에 있으면 고정 요금을 사용합니다.';
$lang['delivery_areas_empty'] = '특별 배송비가 설정된 영역이 아직 없습니다.';
$lang['delivery_area_fee'] = '특별 요금';
$lang['delivery_manage_areas'] = '영역 관리';
$lang['delivery_edit'] = '수정';
$lang['delivery_save'] = '설정 저장';
$lang['delivery_saved'] = '배송비 설정이 저장되었습니다.';
$lang['delivery_save_failed'] = '설정을 저장하지 못했습니다.';
$lang['delivery_error_numbers'] = '유효한 양수를 입력하세요.';
$lang['delivery_error_range'] = '최소 요금은 최대 요금보다 클 수 없습니다.';
$lang['delivery_error_rush'] = '배율은 1에서 5 사이여야 합니다.';
