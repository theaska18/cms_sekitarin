<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_ai_config_heading'] = 'AI 設定';
$lang['sek_ai_config_description'] = 'OpenAI 互換の AI プロバイダーを接続し、新しい本人確認申請を自動審査します。';
$lang['sek_ai_config_focus'] = 'プロバイダー URL、API キー、モデル、自動審査スイッチ。';
$lang['ai_intro'] = '本人確認は送信直後に AI が審査できます。無効・未設定・エラーの場合は手動審査に残ります。';
$lang['ai_provider_title'] = 'AI プロバイダー';
$lang['ai_provider_hint'] = 'OpenAI 互換の chat completions エンドポイントを使用します。ベース URL または完全な /chat/completions URL を入力してください。';
$lang['ai_api_url'] = 'API URL';
$lang['ai_api_url_hint'] = 'ベース URL または完全なエンドポイント。';
$lang['ai_api_key'] = 'API キー';
$lang['ai_api_key_hint'] = 'キーは暗号化して保存され、全文は再表示されません。';
$lang['ai_api_key_keep'] = '空欄のままにすると保存済みキーを保持します。';
$lang['ai_api_key_missing'] = 'キーは未保存です。';
$lang['ai_model'] = 'モデル';
$lang['ai_model_hint'] = 'プロバイダー指定のモデル名。';
$lang['ai_model_custom'] = 'モデル名を入力するか候補から選択。';
$lang['ai_verify_toggle'] = '新しい本人確認申請を AI で審査する';
$lang['ai_verify_hint'] = 'オフの場合、すべて手動審査になります。';
$lang['ai_save'] = '設定を保存';
$lang['ai_test'] = '接続テスト';
$lang['ai_test_hint'] = '先に保存してからテストしてください。保存済みキーを使用します。';
$lang['ai_last_check'] = '前回のテスト';
$lang['ai_never'] = '未テスト';
$lang['ai_enabled_badge'] = 'AI 審査オン';
$lang['ai_disabled_badge'] = 'AI 審査オフ';
$lang['ai_fallback_note'] = 'AI リクエストが失敗・タイムアウト・不明瞭な場合、申請は手動審査に残ります。';
$lang['ai_status_saved'] = 'AI 設定を保存しました。';
$lang['ai_status_save_failed'] = 'AI 設定を保存できませんでした。';
$lang['ai_status_test_ok'] = '接続テストに成功しました。';
$lang['ai_status_test_failed'] = '接続テストに失敗しました。';
$lang['ai_error_api_url_invalid'] = 'API URL は http:// または https:// で始まる必要があります。';
$lang['ai_error_api_url_required'] = 'AI 審査を有効にするには API URL が必要です。';
$lang['ai_error_model_required'] = 'AI 審査を有効にするにはモデルが必要です。';
$lang['ai_error_api_key_required'] = 'AI 審査を有効にするには API キーが必要です。';
$lang['ai_redirect_note'] = '保存またはテストでこのページを再読み込みします。';
$lang['ai_confidence_note'] = 'モデルが確信した場合のみ自動承認し、不明な結果は手動審査になります。';

$lang['ai_provider_vendor'] = 'ベンダー';
$lang['ai_vendor_custom'] = 'カスタム / その他';
$lang['ai_vendor_hint'] = 'ベンダーを選ぶと API URL が自動入力されます。その他の OpenAI 互換 URL は「カスタム」を選択してください。';
$lang['ai_vendor_url_hint'] = '既知のベンダーは自動入力され、「カスタム」または Ollama のみ編集できます。';
$lang['ai_vision_warning'] = '本人確認には image_url を受け付ける画像対応モデルが必要です。テキスト専用モデルは失敗し、手動審査に戻ります。';

$lang['ai_load_models'] = 'API からモデルを読み込む';
$lang['ai_models_loading'] = 'モデルを読み込み中…';
$lang['ai_models_loaded_suffix'] = '件のモデルが見つかりました。';
$lang['ai_models_error'] = 'モデルを読み込めませんでした。';

$lang['ai_model_select_placeholder'] = 'モデルを選択';
$lang['ai_model_custom_option'] = 'その他 / 手動入力…';

$lang['ai_price_title'] = 'AI による注文の初期価格';
$lang['ai_price_toggle'] = 'AI に初期価格を提案させる';
$lang['ai_price_hint'] = '注文確認に進むと、距離・時間・地形・都市・国に基づいて AI が初期価格を入力します。依頼者は変更できます。';
$lang['ai_price_note'] = '上記と同じプロバイダーとモデルを使用します。AI が無効または失敗した場合、アプリは基本的な距離見積もりを使用します。';

$lang['ai_route_title'] = 'ルートの距離と所要時間';
$lang['ai_route_hint'] = '注文の距離と所要時間はサーバーで計算するため、アプリが短い移動を偽装できません。空欄の場合は公開 OSRM サーバーを使用します。';
$lang['ai_route_url'] = 'ルーティングサーバー（OSRM ベース URL）';
$lang['ai_route_note'] = 'OSRM を自前で運用すると公開サーバーの制限を避けられます。接続できない場合は直線距離の推定を使用します。';

$lang['ai_place_title'] = 'エリア名の確認';
$lang['ai_place_hint'] = 'AI がエリア名を変更またはアーカイブする前に、ワーカーが地図ソースで名前を確認します。';
$lang['ai_place_provider'] = '地図ソース';
$lang['ai_place_osm'] = 'OpenStreetMap';
$lang['ai_place_google'] = 'Google Places';
$lang['ai_place_foursquare'] = 'Foursquare';
$lang['ai_place_key'] = '地図 API キー';
$lang['ai_place_key_hint'] = '空欄で保存済みキーを保持します。OSM はキー不要です。';
$lang['ai_delivery_title'] = '配送料（システム・AIなし）';
$lang['ai_delivery_hint'] = 'ルート距離による一般料金：基本料金 +（ステップごとに切り上げた距離 × 1km料金）、最小/最大と端数処理あり。AIは使用しません。特別ゾーンは「エリア」メニューの「特別配送料」を使用します。';
$lang['ai_delivery_base_fee'] = '基本料金';
$lang['ai_delivery_per_km'] = '1km料金';
$lang['ai_delivery_step_km'] = '距離ステップ（km）';
$lang['ai_delivery_min_fee'] = '最低料金';
$lang['ai_delivery_max_fee'] = '最高料金';
$lang['ai_delivery_round_to'] = '切り上げ単位';
$lang['ai_delivery_rush_multiplier'] = '混雑時間の倍率';
$lang['ai_delivery_rush_hint'] = '1未満は無効、1超は提供者のタイムゾーンで06:00–09:00と16:00–19:30に料金を倍率適用します。特別ゾーンは固定料金のままです。';
$lang['ai_error_delivery_numbers'] = '配送料の値は有効な正の数である必要があります。';
$lang['ai_error_delivery_range'] = '最低料金は最高料金を超えられません。';
$lang['ai_error_delivery_rush'] = '倍率は1から5の間で指定してください。';
