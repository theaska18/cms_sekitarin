<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_ai_config_heading'] = 'AI 설정';
$lang['sek_ai_config_description'] = 'OpenAI 호환 AI 공급자를 연결하여 새 본인 확인 신청을 자동으로 검토합니다.';
$lang['sek_ai_config_focus'] = '공급자 URL, API 키, 모델, 자동 검토 스위치.';
$lang['ai_intro'] = '본인 확인은 제출 즉시 AI가 검토할 수 있습니다. 비활성화·미설정·오류 시 수동 검토 대기열에 남습니다.';
$lang['ai_provider_title'] = 'AI 공급자';
$lang['ai_provider_hint'] = 'OpenAI 호환 chat completions 엔드포인트를 사용하세요. 기본 URL 또는 전체 /chat/completions URL을 입력합니다.';
$lang['ai_api_url'] = 'API URL';
$lang['ai_api_url_hint'] = '기본 URL 또는 전체 엔드포인트.';
$lang['ai_api_key'] = 'API 키';
$lang['ai_api_key_hint'] = '키는 암호화되어 저장되며 전체가 다시 표시되지 않습니다.';
$lang['ai_api_key_keep'] = '저장된 키를 유지하려면 비워 두세요.';
$lang['ai_api_key_missing'] = '저장된 키가 없습니다.';
$lang['ai_model'] = '모델';
$lang['ai_model_hint'] = '공급자가 요구하는 모델 이름.';
$lang['ai_model_custom'] = '모델 이름을 입력하거나 추천을 선택하세요.';
$lang['ai_verify_toggle'] = '새 본인 확인 신청을 AI로 검토';
$lang['ai_verify_hint'] = '끄면 모든 신청이 수동 검토를 기다립니다.';
$lang['ai_save'] = '설정 저장';
$lang['ai_test'] = '연결 테스트';
$lang['ai_test_hint'] = '먼저 저장한 뒤 테스트하세요. 저장된 키를 사용합니다.';
$lang['ai_last_check'] = '마지막 테스트';
$lang['ai_never'] = '테스트 안 함';
$lang['ai_enabled_badge'] = 'AI 검토 켜짐';
$lang['ai_disabled_badge'] = 'AI 검토 꺼짐';
$lang['ai_fallback_note'] = 'AI 요청이 실패·시간 초과·불명확하면 신청은 수동 검토로 남습니다.';
$lang['ai_status_saved'] = 'AI 설정이 저장되었습니다.';
$lang['ai_status_save_failed'] = 'AI 설정을 저장하지 못했습니다.';
$lang['ai_status_test_ok'] = '연결 테스트 성공.';
$lang['ai_status_test_failed'] = '연결 테스트 실패.';
$lang['ai_error_api_url_invalid'] = 'API URL은 http:// 또는 https://로 시작해야 합니다.';
$lang['ai_error_api_url_required'] = 'AI 검토를 켜려면 API URL이 필요합니다.';
$lang['ai_error_model_required'] = 'AI 검토를 켜려면 모델이 필요합니다.';
$lang['ai_error_api_key_required'] = 'AI 검토를 켜려면 API 키가 필요합니다.';
$lang['ai_redirect_note'] = '저장 또는 테스트 시 페이지가 새로고침됩니다.';
$lang['ai_confidence_note'] = '모델이 확신할 때만 자동 승인하며 불명확한 결과는 수동 검토로 갑니다.';

$lang['ai_provider_vendor'] = '공급자';
$lang['ai_vendor_custom'] = '사용자 지정 / 기타';
$lang['ai_vendor_hint'] = '공급자를 선택하면 API URL이 자동으로 채워집니다. 다른 OpenAI 호환 URL은 “사용자 지정”을 선택하세요.';
$lang['ai_vendor_url_hint'] = '알려진 공급자는 자동 입력되며, 사용자 지정 또는 Ollama만 편집할 수 있습니다.';
$lang['ai_vision_warning'] = '본인 확인에는 image_url을 지원하는 비전 모델이 필요합니다. 텍스트 전용 모델은 실패하고 수동 검토로 넘어갑니다.';

$lang['ai_load_models'] = 'API에서 모델 불러오기';
$lang['ai_models_loading'] = '모델 불러오는 중…';
$lang['ai_models_loaded_suffix'] = '개의 모델을 찾았습니다.';
$lang['ai_models_error'] = '모델을 불러오지 못했습니다.';

$lang['ai_model_select_placeholder'] = '모델 선택';
$lang['ai_model_custom_option'] = '기타 / 직접 입력…';

$lang['ai_price_title'] = 'AI 초기 주문 가격';
$lang['ai_price_toggle'] = 'AI가 초기 가격을 제안하도록 허용';
$lang['ai_price_hint'] = '주문 검토로 넘어가면 AI가 거리, 시간, 지형, 도시, 국가를 바탕으로 초기 가격을 채웁니다. 요청자는 수정할 수 있습니다.';
$lang['ai_price_note'] = '위와 같은 공급자와 모델을 사용합니다. AI가 꺼져 있거나 실패하면 앱은 기본 거리 추정을 사용합니다.';

$lang['ai_route_title'] = '경로 거리 및 소요 시간';
$lang['ai_route_hint'] = '주문의 거리와 소요 시간은 서버에서 계산하므로 앱이 짧은 이동을 위조할 수 없습니다. 비워 두면 공용 OSRM 서버를 사용합니다.';
$lang['ai_route_url'] = '라우팅 서버(OSRM 기본 URL)';
$lang['ai_route_note'] = 'OSRM을 직접 운영하면 공용 서버 제한을 피할 수 있습니다. 연결할 수 없으면 백엔드가 직선 거리로 추정합니다.';

$lang['ai_place_title'] = '지역 이름 확인';
$lang['ai_place_hint'] = 'AI가 지역 이름을 변경하거나 보관하기 전에 워커가 지도 소스에서 이름을 확인합니다.';
$lang['ai_place_provider'] = '지도 소스';
$lang['ai_place_osm'] = 'OpenStreetMap';
$lang['ai_place_google'] = 'Google Places';
$lang['ai_place_foursquare'] = 'Foursquare';
$lang['ai_place_key'] = '지도 API 키';
$lang['ai_place_key_hint'] = '비워 두면 저장된 키를 유지합니다. OSM은 키가 필요 없습니다.';
$lang['ai_delivery_title'] = '배송비 (시스템, AI 없음)';
$lang['ai_delivery_hint'] = '경로 거리 기준 일반 요금: 기본요금 + (단계별 올림 거리 × km당 요금), 최소/최대 및 반올림 포함. AI를 사용하지 않습니다. 특별 구역은 영역 메뉴의 "특별 배송비"를 사용합니다.';
$lang['ai_delivery_base_fee'] = '기본요금';
$lang['ai_delivery_per_km'] = 'km당 요금';
$lang['ai_delivery_step_km'] = '거리 단위(km)';
$lang['ai_delivery_min_fee'] = '최소 배송비';
$lang['ai_delivery_max_fee'] = '최대 배송비';
$lang['ai_delivery_round_to'] = '올림 단위';
$lang['ai_delivery_rush_multiplier'] = '혼잡 시간 배율';
$lang['ai_delivery_rush_hint'] = '1 미만은 꺼짐으로 간주하며, 1 초과는 제공자 시간대 기준 06:00–09:00 및 16:00–19:30에 요금을 곱합니다. 특별 구역은 고정 요금을 유지합니다.';
$lang['ai_error_delivery_numbers'] = '배송비 값은 유효한 양수여야 합니다.';
$lang['ai_error_delivery_range'] = '최소 배송비는 최대 배송비보다 클 수 없습니다.';
$lang['ai_error_delivery_rush'] = '배율은 1에서 5 사이여야 합니다.';
