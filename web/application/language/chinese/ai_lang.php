<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_ai_config_heading'] = 'AI 配置';
$lang['sek_ai_config_description'] = '连接兼容 OpenAI 的 AI 提供商，使新的身份验证申请可以自动审核。';
$lang['sek_ai_config_focus'] = '提供商 URL、API 密钥、模型和自动验证开关。';
$lang['ai_intro'] = '身份验证提交后可由 AI 立即审核。若未启用、未配置或出错，申请将保留在人工审核队列中。';
$lang['ai_provider_title'] = 'AI 提供商';
$lang['ai_provider_hint'] = '使用兼容 OpenAI 的 chat completions 接口。填写基础 URL 或完整的 /chat/completions URL。';
$lang['ai_api_url'] = 'API URL';
$lang['ai_api_url_hint'] = '基础 URL 或完整接口地址。';
$lang['ai_api_key'] = 'API 密钥';
$lang['ai_api_key_hint'] = '密钥加密保存，之后不再完整显示。';
$lang['ai_api_key_keep'] = '留空以保留已保存的密钥。';
$lang['ai_api_key_missing'] = '尚未保存密钥。';
$lang['ai_model'] = '模型';
$lang['ai_model_hint'] = '按提供商要求填写模型名称。';
$lang['ai_model_custom'] = '输入模型名称或选择建议。';
$lang['ai_verify_toggle'] = '使用 AI 验证新的身份申请';
$lang['ai_verify_hint'] = '关闭后所有申请都等待人工审核。';
$lang['ai_save'] = '保存配置';
$lang['ai_test'] = '测试连接';
$lang['ai_test_hint'] = '请先保存再测试。测试使用已保存的密钥。';
$lang['ai_last_check'] = '上次测试';
$lang['ai_never'] = '尚未测试';
$lang['ai_enabled_badge'] = 'AI 验证已开启';
$lang['ai_disabled_badge'] = 'AI 验证已关闭';
$lang['ai_fallback_note'] = '如果 AI 请求失败、超时或回答不明确，申请将保留待人工审核。';
$lang['ai_status_saved'] = 'AI 配置已保存。';
$lang['ai_status_save_failed'] = 'AI 配置保存失败。';
$lang['ai_status_test_ok'] = '连接测试成功。';
$lang['ai_status_test_failed'] = '连接测试失败。';
$lang['ai_error_api_url_invalid'] = 'API URL 必须以 http:// 或 https:// 开头。';
$lang['ai_error_api_url_required'] = '启用 AI 验证时必须填写 API URL。';
$lang['ai_error_model_required'] = '启用 AI 验证时必须填写模型。';
$lang['ai_error_api_key_required'] = '启用 AI 验证时必须填写 API 密钥。';
$lang['ai_redirect_note'] = '保存或测试后页面会重新加载。';
$lang['ai_confidence_note'] = '仅当模型有把握时自动批准；不明确的结果转人工审核。';

$lang['ai_provider_vendor'] = '供应商';
$lang['ai_vendor_custom'] = '自定义 / 其他';
$lang['ai_vendor_hint'] = '选择供应商以自动填写 API URL。选择“自定义”可输入其他兼容 OpenAI 的 URL。';
$lang['ai_vendor_url_hint'] = '已知供应商自动填写；仅“自定义”或 Ollama 可编辑。';
$lang['ai_vision_warning'] = '身份验证需要支持 image_url 的视觉模型。纯文本模型会失败并转为人工审核。';

$lang['ai_load_models'] = '从 API 加载模型';
$lang['ai_models_loading'] = '正在加载模型…';
$lang['ai_models_loaded_suffix'] = '个模型已找到。';
$lang['ai_models_error'] = '无法加载模型。';

$lang['ai_model_select_placeholder'] = '选择模型';
$lang['ai_model_custom_option'] = '其他 / 手动输入…';

$lang['ai_price_title'] = 'AI 初始订单价格';
$lang['ai_price_toggle'] = '让 AI 建议初始订单价格';
$lang['ai_price_hint'] = '当请求者继续到订单确认时，AI 根据距离、时长、地形、城市和国家填写初始价格。请求者仍可修改。';
$lang['ai_price_note'] = '使用上方的同一提供商和模型。若 AI 关闭或失败，应用使用基础距离估算。';

$lang['ai_route_title'] = '路线距离和时长';
$lang['ai_route_hint'] = '订单的距离和时长由服务器计算，客户端无法伪造短途行程。留空则使用公共 OSRM 服务器。';
$lang['ai_route_url'] = '路线服务器（OSRM 基础地址）';
$lang['ai_route_note'] = '自建 OSRM 可避免公共服务器限流。若路线服务器不可达，后端会使用直线估算。';

$lang['ai_place_title'] = '区域名称验证';
$lang['ai_place_hint'] = 'AI 重命名或归档区域前，worker 会在地图来源中核对名称。';
$lang['ai_place_provider'] = '地图来源';
$lang['ai_place_osm'] = 'OpenStreetMap';
$lang['ai_place_google'] = 'Google Places';
$lang['ai_place_foursquare'] = 'Foursquare';
$lang['ai_place_key'] = '地图 API 密钥';
$lang['ai_place_key_hint'] = '留空以保留已保存的密钥。OSM 不需要密钥。';
$lang['ai_delivery_title'] = '配送费（系统，无 AI）';
$lang['ai_delivery_hint'] = '按路线距离的通用费率：基础费 +（按步长向上取整的距离 × 每公里费率），含最低/最高和取整。不使用 AI。特殊区域使用“区域”菜单中的“特殊配送费”。';
$lang['ai_delivery_base_fee'] = '基础费';
$lang['ai_delivery_per_km'] = '每公里费率';
$lang['ai_delivery_step_km'] = '距离步长（km）';
$lang['ai_delivery_min_fee'] = '最低费用';
$lang['ai_delivery_max_fee'] = '最高费用';
$lang['ai_delivery_round_to'] = '向上取整到';
$lang['ai_delivery_rush_multiplier'] = '高峰时段倍率';
$lang['ai_delivery_rush_hint'] = '小于 1 视为关闭；大于 1 会在提供方时区的 06:00–09:00 和 16:00–19:30 乘以倍率。特殊区域保持固定费用。';
$lang['ai_error_delivery_numbers'] = '配送费数值必须为有效的正数。';
$lang['ai_error_delivery_range'] = '最低费用不能高于最高费用。';
$lang['ai_error_delivery_rush'] = '倍率必须在 1 到 5 之间。';
