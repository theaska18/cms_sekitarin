<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$t = function ($key, $fallback) use ($labels) {
    return isset($labels[$key]) && $labels[$key] !== '' ? $labels[$key] : $fallback;
};
$config = isset($ai_config) && is_array($ai_config) ? $ai_config : array();
$errors = isset($ai_errors) && is_array($ai_errors) ? $ai_errors : array();
$status = isset($ai_status) ? (string) $ai_status : '';
$message = isset($ai_message) ? (string) $ai_message : '';
$can_update = !empty($ai_can_update);
$enabled = !empty($ai_enabled);
$price_enabled = !empty($ai_price_enabled);
$has_key = !empty($ai_has_key);
$masked = isset($ai_key_masked) ? (string) $ai_key_masked : '';
$key_plain = isset($ai_key_plain) ? (string) $ai_key_plain : '';
$place_provider = isset($ai_place_provider) ? (string) $ai_place_provider : 'osm';
$route_url = isset($ai_route_url) ? (string) $ai_route_url : '';
$delivery = isset($ai_delivery_config) && is_array($ai_delivery_config)
    ? $ai_delivery_config
    : array(
        'delivery_base_fee' => 5000.0,
        'delivery_per_km' => 2500.0,
        'delivery_step_km' => 0.5,
        'delivery_min_fee' => 5000.0,
        'delivery_max_fee' => 50000.0,
        'delivery_round_to' => 500.0,
        'delivery_rush_multiplier' => 1.0,
    );
$place_key_plain = isset($ai_place_key_plain) ? (string) $ai_place_key_plain : '';
$place_key_masked = isset($ai_place_key_masked) ? (string) $ai_place_key_masked : '';
$api_url = isset($config['api_url']) ? (string) $config['api_url'] : '';
$model = isset($config['model']) ? (string) $config['model'] : '';
$last_status = isset($config['last_check_status']) ? (string) $config['last_check_status'] : '';
$last_message = isset($config['last_check_message']) ? (string) $config['last_check_message'] : '';
$last_at = isset($config['last_checked_at']) && $config['last_checked_at'] ? (string) $config['last_checked_at'] : '';
$csrf_name = $this->security->get_csrf_token_name();
$csrf_hash = $this->security->get_csrf_hash();
$error_labels = array(
    'api_url_invalid' => $t('ai_error_api_url_invalid', 'The API URL must start with http:// or https://.'),
    'api_url_required' => $t('ai_error_api_url_required', 'API URL is required when AI verification is enabled.'),
    'model_required' => $t('ai_error_model_required', 'Model is required when AI verification is enabled.'),
    'api_key_required' => $t('ai_error_api_key_required', 'API key is required when AI verification is enabled.'),
    'delivery_numbers_invalid' => $t('ai_error_delivery_numbers', 'Delivery fee values must be valid positive numbers.'),
    'delivery_range_invalid' => $t('ai_error_delivery_range', 'Minimum delivery fee cannot be greater than the maximum fee.'),
    'delivery_rush_invalid' => $t('ai_error_delivery_rush', 'The rush-hour multiplier must be between 1 and 5.'),
);
$status_labels = array(
    'saved' => $t('ai_status_saved', 'AI configuration saved.'),
    'save_failed' => $t('ai_status_save_failed', 'AI configuration could not be saved.'),
    'test_ok' => $t('ai_status_test_ok', 'Connection test succeeded.'),
    'test_failed' => $t('ai_status_test_failed', 'Connection test failed.'),
);
$providers = isset($ai_providers) && is_array($ai_providers) ? $ai_providers : array();
$provider = isset($ai_provider) && isset($providers[$ai_provider]) ? (string) $ai_provider : 'custom';
$provider_labels = array(
    'openai' => 'OpenAI',
    'opencode' => 'OpenCode Zen',
    'opencode_go' => 'OpenCode Go',
    'gemini' => 'Google Gemini',
    'openrouter' => 'OpenRouter',
    'groq' => 'Groq',
    'mistral' => 'Mistral',
    'deepseek' => 'DeepSeek',
    'xai' => 'xAI',
    'together' => 'Together AI',
    'ollama' => 'Ollama',
    'custom' => $t('ai_vendor_custom', 'Custom / other'),
);
$provider_url = $api_url !== '' ? $api_url : (isset($providers[$provider]['url']) ? (string) $providers[$provider]['url'] : '');
$editable_url = !empty($providers[$provider]['editable_url']);
$suggestions = isset($providers[$provider]['models']) ? $providers[$provider]['models'] : array();
?>
<main class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
    <nav aria-label="Breadcrumb" class="mb-5 text-sm text-slate-500">
        <span><?= html_escape($t('admin_application', 'Application')) ?></span>
        <span aria-hidden="true" class="mx-2">/</span>
        <span aria-current="page" class="font-medium text-slate-800"><?= html_escape($t('sek_ai_config_heading', 'AI configuration')) ?></span>
    </nav>

    <header class="mb-6">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-3xl font-bold tracking-tight text-slate-950"><?= html_escape($t('sek_ai_config_heading', 'AI configuration')) ?></h1>
            <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold <?= $enabled ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-600' ?>">
                <span class="h-1.5 w-1.5 rounded-full <?= $enabled ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                <?= html_escape($enabled ? $t('ai_enabled_badge', 'AI verification on') : $t('ai_disabled_badge', 'AI verification off')) ?>
            </span>
        </div>
        <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600"><?= html_escape($t('ai_intro', 'Identity verification can be reviewed by AI as soon as it is submitted. If the provider is disabled, not configured, or returns an error, the submission stays in the manual review queue.')) ?></p>
    </header>

    <?php if ($status !== '' && isset($status_labels[$status])): ?>
        <div role="alert" class="mb-5 rounded-xl border px-4 py-3 text-sm <?= in_array($status, array('saved', 'test_ok'), TRUE) ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' ?>">
            <p class="font-semibold"><?= html_escape($status_labels[$status]) ?></p>
            <?php if ($message !== ''): ?><p class="mt-1 break-words"><?= html_escape($message) ?></p><?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div role="alert" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            <ul class="list-disc space-y-1 pl-5">
                <?php foreach ($errors as $error): ?>
                    <li><?= html_escape(isset($error_labels[$error]) ? $error_labels[$error] : $error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="/admin/application/ai" class="space-y-5">
        <input type="hidden" name="<?= html_escape($csrf_name) ?>" value="<?= html_escape($csrf_hash) ?>">

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('ai_provider_title', 'AI provider')) ?></h2>
            <p class="mt-1 text-sm text-slate-600"><?= html_escape($t('ai_provider_hint', 'Use an OpenAI-compatible chat completions endpoint.')) ?></p>

            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="ai-provider" class="block text-sm font-semibold text-slate-800"><?= html_escape($t('ai_provider_vendor', 'Vendor')) ?></label>
                    <select id="ai-provider" name="provider" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200" <?= $can_update ? '' : 'disabled' ?>>
                        <?php foreach ($providers as $key => $definition): ?>
                            <option value="<?= html_escape($key) ?>" <?= $key === $provider ? 'selected' : '' ?>><?= html_escape(isset($provider_labels[$key]) ? $provider_labels[$key] : $key) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="mt-1 text-xs text-slate-500"><?= html_escape($t('ai_vendor_hint', 'Choose a vendor to fill the API URL automatically. Pick Custom to enter another OpenAI-compatible URL.')) ?></p>
                </div>

                <div class="sm:col-span-2">
                    <label for="ai-api-url" class="block text-sm font-semibold text-slate-800"><?= html_escape($t('ai_api_url', 'API URL')) ?></label>
                    <input id="ai-api-url" name="api_url" type="url" value="<?= html_escape($provider_url) ?>" placeholder="https://api.openai.com/v1" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200" <?= $can_update && $editable_url ? '' : 'readonly' ?> <?= $can_update ? '' : 'disabled' ?>>
                    <p class="mt-1 text-xs text-slate-500"><?= html_escape($t('ai_vendor_url_hint', 'Filled automatically for a known vendor; editable only for Custom or Ollama.')) ?></p>
                </div>

                <div>
                    <label for="ai-api-key" class="block text-sm font-semibold text-slate-800"><?= html_escape($t('ai_api_key', 'API key')) ?></label>
                    <input id="ai-api-key" name="api_key" type="text" value="<?= html_escape($key_plain) ?>" autocomplete="off" spellcheck="false" placeholder="<?= $has_key ? html_escape($masked) : html_escape($t('ai_api_key_missing', 'No key saved yet.')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-mono text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200" <?= $can_update ? '' : 'disabled' ?>>
                    <p class="mt-1 text-xs text-slate-500"><?= html_escape($t('ai_api_key_keep', 'Leave blank to keep the saved key.')) ?></p>
                </div>

                <div>
                    <label for="ai-model-select" class="block text-sm font-semibold text-slate-800"><?= html_escape($t('ai_model', 'Model')) ?></label>
                    <select id="ai-model-select" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200" <?= $can_update ? '' : 'disabled' ?>>
                        <option value="">— <?= html_escape($t('ai_model_select_placeholder', 'Pilih model')) ?> —</option>
                        <?php
                        $model_options = $suggestions;
                        if ($model !== '' && !in_array($model, $model_options, TRUE)) {
                            $model_options[] = $model;
                        }
                        foreach ($model_options as $option_model):
                        ?>
                            <option value="<?= html_escape($option_model) ?>" <?= $option_model === $model ? 'selected' : '' ?>><?= html_escape($option_model) ?></option>
                        <?php endforeach; ?>
                        <option value="__custom__"><?= html_escape($t('ai_model_custom_option', 'Lainnya / ketik manual…')) ?></option>
                    </select>
                    <input id="ai-model-manual" type="text" value="" placeholder="<?= html_escape($t('ai_model_custom', 'Type a model name')) ?>" class="mt-2 hidden w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200" <?= $can_update ? '' : 'disabled' ?>>
                    <input id="ai-model" name="model" type="hidden" value="<?= html_escape($model) ?>">
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <?php if ($can_update): ?>
                            <button type="button" id="ai-load-models" class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 hover:bg-slate-50">
                                <?= html_escape($t('ai_load_models', 'Load models from API')) ?>
                            </button>
                        <?php endif; ?>
                        <span id="ai-model-status" class="text-xs text-slate-500"></span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500"><?= html_escape($t('ai_model_hint', 'Model name required by the provider.')) ?></p>
                </div>
            </div>
            <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900"><?= html_escape($t('ai_vision_warning', 'Identity verification needs a vision-capable model that accepts image_url content. Text-only models will fail and fall back to manual review.')) ?></p>
            <script>
            (function () {
                var providers = <?= json_encode($providers, JSON_UNESCAPED_SLASHES) ?>;
                var select = document.getElementById('ai-provider');
                var url = document.getElementById('ai-api-url');
                var modelSelect = document.getElementById('ai-model-select');
                var modelManual = document.getElementById('ai-model-manual');
                var model = document.getElementById('ai-model');
                if (!select || !url || !modelSelect || !modelManual || !model) return;
                var customLabel = <?= json_encode($t('ai_model_custom_option', 'Lainnya / ketik manual…')) ?>;
                var placeholderLabel = <?= json_encode('— ' . $t('ai_model_select_placeholder', 'Pilih model') . ' —') ?>;
                var saveForm = document.querySelector('form[action="/admin/application/ai"]');
                function updateCsrfFromHtml(html) {
                    var match = String(html || '').match(/name="csrf_test_name" value="([^"]+)"/);
                    if (!match) return;
                    document.querySelectorAll('input[name="csrf_test_name"]').forEach(function (input) {
                        input.value = match[1];
                    });
                }
                function refreshCsrf() {
                    return fetch(window.location.href, {credentials: 'same-origin'})
                        .then(function (response) { return response.text(); })
                        .then(updateCsrfFromHtml);
                }
                if (saveForm) {
                    saveForm.addEventListener('submit', function (event) {
                        if (saveForm.dataset.csrfReady === '1') {
                            delete saveForm.dataset.csrfReady;
                            return;
                        }
                        event.preventDefault();
                        refreshCsrf().catch(function () { return null; }).then(function () {
                            saveForm.dataset.csrfReady = '1';
                            if (saveForm.requestSubmit) {
                                saveForm.requestSubmit();
                            } else {
                                saveForm.submit();
                            }
                        });
                    });
                }
                function toggleManual() {
                    if (modelSelect.value === '__custom__') {
                        modelManual.classList.remove('hidden');
                        model.value = modelManual.value;
                    } else {
                        modelManual.classList.add('hidden');
                        model.value = modelSelect.value;
                    }
                }
                function renderModels(models) {
                    var current = model.value;
                    var list = (models || []).slice();
                    if (current && current !== '__custom__' && list.indexOf(current) === -1) {
                        list.unshift(current);
                    }
                    modelSelect.innerHTML = '';
                    var empty = document.createElement('option');
                    empty.value = '';
                    empty.textContent = placeholderLabel;
                    modelSelect.appendChild(empty);
                    list.forEach(function (name) {
                        var option = document.createElement('option');
                        option.value = name;
                        option.textContent = name;
                        modelSelect.appendChild(option);
                    });
                    var custom = document.createElement('option');
                    custom.value = '__custom__';
                    custom.textContent = customLabel;
                    modelSelect.appendChild(custom);
                    if (current && list.indexOf(current) !== -1) {
                        modelSelect.value = current;
                    }
                    toggleManual();
                }
                modelSelect.addEventListener('change', toggleManual);
                modelManual.addEventListener('input', function () {
                    if (modelSelect.value === '__custom__') model.value = modelManual.value;
                });
                var csrfName = <?= json_encode($csrf_name) ?>;
                var csrfHash = <?= json_encode($csrf_hash) ?>;
                var loadButton = document.getElementById('ai-load-models');
                var status = document.getElementById('ai-model-status');
                if (loadButton && status) {
                    loadButton.addEventListener('click', function () {
                        loadButton.disabled = true;
                        status.textContent = <?= json_encode($t('ai_models_loading', 'Loading models…')) ?>;
                        var saved = saveForm
                            ? fetch(saveForm.action, {method: 'POST', body: new FormData(saveForm), credentials: 'same-origin'})
                                .then(function (response) { return response.text(); })
                                .then(updateCsrfFromHtml)
                            : Promise.resolve();
                        saved.catch(function () { return null; }).then(function () {
                        return fetch('/admin/application/ai/models', {
                            method: 'GET',
                            headers: {'Accept': 'application/json'}
                        });
                        }).then(function (response) {
                            if (!response.ok) {
                                throw new Error('HTTP ' + response.status);
                            }
                            return response.json();
                        }).then(function (payload) {
                            if (payload.ok && payload.models && payload.models.length) {
                                renderModels(payload.models);
                                status.textContent = payload.models.length + ' <?= html_escape($t('ai_models_loaded_suffix', 'models found.')) ?>';
                            } else {
                                status.textContent = <?= json_encode($t('ai_models_error', 'Could not load models.')) ?> + (payload.message ? ' — ' + payload.message : '');
                            }
                        }).catch(function (error) {
                            status.textContent = <?= json_encode($t('ai_models_error', 'Could not load models.')) ?> + (error && error.message ? ' — ' + error.message : '');
                        }).finally(function () {
                            loadButton.disabled = false;
                        });
                    });
                }
                select.addEventListener('change', function () {
                    var provider = providers[select.value] || {};
                    url.readOnly = !provider.editable_url;
                    if (provider.url) url.value = provider.url;
                    if (!provider.editable_url) url.value = provider.url || '';
                    model.value = '';
                    modelManual.value = '';
                    renderModels(provider.models || []);
                });
            })();
            </script>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <label class="flex items-start gap-3">
                <input type="checkbox" name="verify_enabled" value="1" class="mt-1 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" <?= $enabled ? 'checked' : '' ?> <?= $can_update ? '' : 'disabled' ?>>
                <span>
                    <span class="block text-sm font-semibold text-slate-900"><?= html_escape($t('ai_verify_toggle', 'Verify new identity submissions with AI')) ?></span>
                    <span class="mt-1 block text-sm text-slate-600"><?= html_escape($t('ai_verify_hint', 'When off, every submission waits for manual review.')) ?></span>
                </span>
            </label>
            <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
                <?= html_escape($t('ai_fallback_note', 'If the AI request fails, times out, or returns an unclear answer, the submission is left pending for manual review.')) ?>
            </div>
            <p class="mt-2 text-xs text-slate-500"><?= html_escape($t('ai_confidence_note', 'A submission is approved automatically only when the model is confident; unclear results go to manual review.')) ?></p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('ai_price_title', 'AI initial order price')) ?></h2>
            <p class="mt-1 text-sm text-slate-600"><?= html_escape($t('ai_price_hint', 'When the requester continues to the order review, AI fills the initial price from distance, duration, terrain, city and country. The requester can still change it.')) ?></p>
            <label class="mt-4 flex items-start gap-3">
                <input type="checkbox" name="price_enabled" value="1" class="mt-1 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" <?= $price_enabled ? 'checked' : '' ?> <?= $can_update ? '' : 'disabled' ?>>
                <span class="block text-sm font-semibold text-slate-900"><?= html_escape($t('ai_price_toggle', 'Let AI suggest the initial order price')) ?></span>
            </label>
            <p class="mt-2 text-xs text-slate-500"><?= html_escape($t('ai_price_note', 'Uses the same provider and model above. If AI is off or fails, the app leaves the price empty/uses a basic distance estimate.')) ?></p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('ai_place_title', 'Area name verification')) ?></h2>
            <p class="mt-1 text-sm text-slate-600"><?= html_escape($t('ai_place_hint', 'Before AI renames or archives an area, the worker checks the name against map sources.')) ?></p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-semibold text-slate-800" for="ai-place-provider"><?= html_escape($t('ai_place_provider', 'Map source')) ?></label>
                    <select id="ai-place-provider" name="place_provider" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm" <?= $can_update ? '' : 'disabled' ?>>
                        <option value="osm" <?= $place_provider === 'osm' ? 'selected' : '' ?>><?= html_escape($t('ai_place_osm', 'OpenStreetMap (Photon/Nominatim)')) ?></option>
                        <option value="google" <?= $place_provider === 'google' ? 'selected' : '' ?>><?= html_escape($t('ai_place_google', 'Google Places')) ?></option>
                        <option value="foursquare" <?= $place_provider === 'foursquare' ? 'selected' : '' ?>><?= html_escape($t('ai_place_foursquare', 'Foursquare')) ?></option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-800" for="ai-place-key"><?= html_escape($t('ai_place_key', 'Map API key (Google/Foursquare)')) ?></label>
                    <input id="ai-place-key" name="place_api_key" type="text" value="<?= html_escape($place_key_plain) ?>" autocomplete="off" spellcheck="false" placeholder="<?= html_escape($place_key_masked !== '' ? $place_key_masked : $t('ai_api_key_missing', 'No key saved yet.')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-mono text-sm" <?= $can_update ? '' : 'disabled' ?>>
                    <p class="mt-1 text-xs text-slate-500"><?= html_escape($t('ai_place_key_hint', 'Leave blank to keep the saved key. OSM needs no key.')) ?></p>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('ai_delivery_title', 'Delivery fee (system, no AI)')) ?></h2>
            <p class="mt-1 text-sm text-slate-600"><?= html_escape($t('ai_delivery_hint', 'General tariff from route distance: base fee + (distance rounded up per step × fee per km), with min/max and rounding. No AI is used. Special zones use the "Delivery fee" override on the Areas menu.')) ?></p>
            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label class="block text-sm font-semibold text-slate-800" for="ai-delivery-base-fee"><?= html_escape($t('ai_delivery_base_fee', 'Base fee')) ?></label>
                    <input id="ai-delivery-base-fee" name="delivery_base_fee" type="number" min="0" step="0.01" value="<?= html_escape(number_format((float) ($delivery['delivery_base_fee'] ?? 0), 2, '.', '')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200" <?= $can_update ? '' : 'disabled' ?>>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-800" for="ai-delivery-per-km"><?= html_escape($t('ai_delivery_per_km', 'Fee per km')) ?></label>
                    <input id="ai-delivery-per-km" name="delivery_per_km" type="number" min="0" step="0.01" value="<?= html_escape(number_format((float) ($delivery['delivery_per_km'] ?? 0), 2, '.', '')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200" <?= $can_update ? '' : 'disabled' ?>>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-800" for="ai-delivery-step-km"><?= html_escape($t('ai_delivery_step_km', 'Distance step (km)')) ?></label>
                    <input id="ai-delivery-step-km" name="delivery_step_km" type="number" min="0" step="0.01" value="<?= html_escape(number_format((float) ($delivery['delivery_step_km'] ?? 0), 2, '.', '')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200" <?= $can_update ? '' : 'disabled' ?>>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-800" for="ai-delivery-min-fee"><?= html_escape($t('ai_delivery_min_fee', 'Minimum fee')) ?></label>
                    <input id="ai-delivery-min-fee" name="delivery_min_fee" type="number" min="0" step="0.01" value="<?= html_escape(number_format((float) ($delivery['delivery_min_fee'] ?? 0), 2, '.', '')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200" <?= $can_update ? '' : 'disabled' ?>>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-800" for="ai-delivery-max-fee"><?= html_escape($t('ai_delivery_max_fee', 'Maximum fee')) ?></label>
                    <input id="ai-delivery-max-fee" name="delivery_max_fee" type="number" min="0" step="0.01" value="<?= html_escape(number_format((float) ($delivery['delivery_max_fee'] ?? 0), 2, '.', '')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200" <?= $can_update ? '' : 'disabled' ?>>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-800" for="ai-delivery-round-to"><?= html_escape($t('ai_delivery_round_to', 'Round up to')) ?></label>
                    <input id="ai-delivery-round-to" name="delivery_round_to" type="number" min="0" step="0.01" value="<?= html_escape(number_format((float) ($delivery['delivery_round_to'] ?? 0), 2, '.', '')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200" <?= $can_update ? '' : 'disabled' ?>>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-800" for="ai-delivery-rush-multiplier"><?= html_escape($t('ai_delivery_rush_multiplier', 'Rush-hour multiplier')) ?></label>
                    <input id="ai-delivery-rush-multiplier" name="delivery_rush_multiplier" type="number" min="1" step="0.05" value="<?= html_escape(number_format((float) ($delivery['delivery_rush_multiplier'] ?? 0), 2, '.', '')) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200" <?= $can_update ? '' : 'disabled' ?>>
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-500"><?= html_escape($t('ai_delivery_rush_hint', 'Rush-hour multiplier below 1 is treated as off; values above 1 apply during 06.00–09.00 and 16.00–19.30 in the provider timezone. Special zones keep their flat fee.')) ?></p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-lg font-semibold text-slate-900"><?= html_escape($t('ai_route_title', 'Route distance and duration')) ?></h2>
            <p class="mt-1 text-sm text-slate-600"><?= html_escape($t('ai_route_hint', 'Orders compute distance and duration on the server so a client cannot fake a short trip. Leave blank to use the public OSRM server.')) ?></p>
            <div class="mt-4">
                <label class="block text-sm font-semibold text-slate-800" for="ai-route-url"><?= html_escape($t('ai_route_url', 'Routing server (OSRM base URL)')) ?></label>
                <input id="ai-route-url" name="route_url" type="text" value="<?= html_escape($route_url) ?>" autocomplete="off" spellcheck="false" placeholder="https://router.project-osrm.org" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-mono text-sm" <?= $can_update ? '' : 'disabled' ?>>
                <p class="mt-1 text-xs text-slate-500"><?= html_escape($t('ai_route_note', 'Self-hosting OSRM avoids the public server rate limit. If the router is unreachable the backend falls back to a straight-line estimate.')) ?></p>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-sm font-semibold text-slate-900"><?= html_escape($t('ai_last_check', 'Last test')) ?></h2>
            <?php if ($last_at !== ''): ?>
                <p class="mt-1 text-sm <?= $last_status === 'ok' ? 'text-emerald-700' : 'text-rose-700' ?>">
                    <?= html_escape($last_at) ?><?= $last_message !== '' ? ' — ' . html_escape($last_message) : '' ?>
                </p>
            <?php else: ?>
                <p class="mt-1 text-sm text-slate-500"><?= html_escape($t('ai_never', 'Never tested')) ?></p>
            <?php endif; ?>
            <p class="mt-2 text-xs text-slate-500"><?= html_escape($t('ai_redirect_note', 'Saving or testing reloads this page.')) ?></p>
        </section>

        <?php if ($can_update): ?>
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    <?= html_escape($t('ai_save', 'Save configuration')) ?>
                </button>
                <span class="text-xs text-slate-500"><?= html_escape($t('ai_test_hint', 'Save first, then test. The test uses the saved key.')) ?></span>
            </div>
        <?php endif; ?>
    </form>

    <?php if ($can_update): ?>
        <form method="post" action="/admin/application/ai/test" class="mt-4">
            <input type="hidden" name="<?= html_escape($csrf_name) ?>" value="<?= html_escape($csrf_hash) ?>">
            <button type="submit" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <?= html_escape($t('ai_test', 'Test connection')) ?>
            </button>
        </form>
    <?php endif; ?>
</main>
