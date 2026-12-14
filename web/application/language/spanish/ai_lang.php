<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_ai_config_heading'] = 'Configuración de IA';
$lang['sek_ai_config_description'] = 'Conecta un proveedor de IA compatible con OpenAI para verificar automáticamente las nuevas solicitudes de identidad.';
$lang['sek_ai_config_focus'] = 'URL del proveedor, clave API, modelo y el interruptor de verificación automática.';
$lang['ai_intro'] = 'La verificación de identidad puede ser revisada por la IA al enviarse. Si está desactivada, sin configurar o falla, la solicitud queda en revisión manual.';
$lang['ai_provider_title'] = 'Proveedor de IA';
$lang['ai_provider_hint'] = 'Usa un endpoint chat completions compatible con OpenAI. Introduce la URL base o la URL completa /chat/completions.';
$lang['ai_api_url'] = 'URL de API';
$lang['ai_api_url_hint'] = 'URL base o endpoint completo.';
$lang['ai_api_key'] = 'Clave API';
$lang['ai_api_key_hint'] = 'La clave se guarda cifrada y nunca se muestra completa.';
$lang['ai_api_key_keep'] = 'Déjalo vacío para conservar la clave guardada.';
$lang['ai_api_key_missing'] = 'Aún no hay clave guardada.';
$lang['ai_model'] = 'Modelo';
$lang['ai_model_hint'] = 'Nombre del modelo según el proveedor.';
$lang['ai_model_custom'] = 'Escribe un modelo o elige una sugerencia.';
$lang['ai_verify_toggle'] = 'Verificar nuevas solicitudes de identidad con IA';
$lang['ai_verify_hint'] = 'Apagado, todas las solicitudes esperan revisión manual.';
$lang['ai_save'] = 'Guardar configuración';
$lang['ai_test'] = 'Probar conexión';
$lang['ai_test_hint'] = 'Guarda primero y luego prueba. La prueba usa la clave guardada.';
$lang['ai_last_check'] = 'Última prueba';
$lang['ai_never'] = 'Nunca probado';
$lang['ai_enabled_badge'] = 'Verificación IA activa';
$lang['ai_disabled_badge'] = 'Verificación IA inactiva';
$lang['ai_fallback_note'] = 'Si la solicitud de IA falla, expira o responde de forma ambigua, la solicitud queda para revisión manual.';
$lang['ai_status_saved'] = 'Configuración de IA guardada.';
$lang['ai_status_save_failed'] = 'No se pudo guardar la configuración de IA.';
$lang['ai_status_test_ok'] = 'Prueba de conexión correcta.';
$lang['ai_status_test_failed'] = 'Prueba de conexión fallida.';
$lang['ai_error_api_url_invalid'] = 'La URL de API debe empezar por http:// o https://.';
$lang['ai_error_api_url_required'] = 'La URL de API es obligatoria al activar la verificación IA.';
$lang['ai_error_model_required'] = 'El modelo es obligatorio al activar la verificación IA.';
$lang['ai_error_api_key_required'] = 'La clave API es obligatoria al activar la verificación IA.';
$lang['ai_redirect_note'] = 'Guardar o probar recarga esta página.';
$lang['ai_confidence_note'] = 'Solo se aprueba automáticamente cuando el modelo está seguro; los resultados ambiguos van a revisión manual.';

$lang['ai_provider_vendor'] = 'Proveedor';
$lang['ai_vendor_custom'] = 'Personalizado / otro';
$lang['ai_vendor_hint'] = 'Elige un proveedor para rellenar la URL de API automáticamente. Elige Personalizado para otra URL compatible con OpenAI.';
$lang['ai_vendor_url_hint'] = 'Se rellena automáticamente para un proveedor conocido; solo editable para Personalizado u Ollama.';
$lang['ai_vision_warning'] = 'La verificación de identidad necesita un modelo con visión que acepte image_url. Los modelos solo de texto fallarán y pasarán a revisión manual.';

$lang['ai_load_models'] = 'Cargar modelos desde la API';
$lang['ai_models_loading'] = 'Cargando modelos…';
$lang['ai_models_loaded_suffix'] = 'modelos encontrados.';
$lang['ai_models_error'] = 'No se pudieron cargar los modelos.';

$lang['ai_model_select_placeholder'] = 'Elegir modelo';
$lang['ai_model_custom_option'] = 'Otro / escribir manualmente…';

$lang['ai_price_title'] = 'Precio inicial del pedido con IA';
$lang['ai_price_toggle'] = 'Dejar que la IA sugiera el precio inicial';
$lang['ai_price_hint'] = 'Al continuar a la revisión, la IA rellena el precio inicial según distancia, duración, terreno, ciudad y país. El solicitante puede cambiarlo.';
$lang['ai_price_note'] = 'Usa el mismo proveedor y modelo de arriba. Si la IA está desactivada o falla, la app usa una estimación básica por distancia.';

$lang['ai_route_title'] = 'Distancia y duración de la ruta';
$lang['ai_route_hint'] = 'Los pedidos calculan la distancia y la duración en el servidor para que una app no pueda falsear un viaje corto. Déjelo vacío para usar el servidor público de OSRM.';
$lang['ai_route_url'] = 'Servidor de rutas (URL base de OSRM)';
$lang['ai_route_note'] = 'Alojar OSRM propio evita el límite del servidor público. Si el servidor no responde, el backend usa una estimación en línea recta.';

$lang['ai_place_title'] = 'Verificación del nombre de área';
$lang['ai_place_hint'] = 'Antes de renombrar o archivar un área, el worker comprueba el nombre en fuentes de mapas.';
$lang['ai_place_provider'] = 'Fuente de mapa';
$lang['ai_place_osm'] = 'OpenStreetMap';
$lang['ai_place_google'] = 'Google Places';
$lang['ai_place_foursquare'] = 'Foursquare';
$lang['ai_place_key'] = 'Clave API de mapas';
$lang['ai_place_key_hint'] = 'Déjalo vacío para conservar la clave. OSM no necesita clave.';
$lang['ai_delivery_title'] = 'Tarifa de envío (sistema, sin IA)';
$lang['ai_delivery_hint'] = 'Tarifa general por distancia de ruta: tarifa base + (distancia redondeada hacia arriba por tramo × tarifa por km), con mínimo/máximo y redondeo. No se usa IA. Las zonas especiales usan el campo "Tarifa de envío especial" en el menú Áreas.';
$lang['ai_delivery_base_fee'] = 'Tarifa base';
$lang['ai_delivery_per_km'] = 'Tarifa por km';
$lang['ai_delivery_step_km'] = 'Paso de distancia (km)';
$lang['ai_delivery_min_fee'] = 'Tarifa mínima';
$lang['ai_delivery_max_fee'] = 'Tarifa máxima';
$lang['ai_delivery_round_to'] = 'Redondear hacia arriba a';
$lang['ai_delivery_rush_multiplier'] = 'Multiplicador hora punta';
$lang['ai_delivery_rush_hint'] = 'Los valores menores que 1 se consideran desactivados; los mayores que 1 multiplican la tarifa de 06:00 a 09:00 y de 16:00 a 19:30 en la zona horaria del proveedor. Las zonas especiales mantienen su tarifa fija.';
$lang['ai_error_delivery_numbers'] = 'Los valores de tarifa deben ser números positivos válidos.';
$lang['ai_error_delivery_range'] = 'La tarifa mínima no puede ser mayor que la máxima.';
$lang['ai_error_delivery_rush'] = 'El multiplicador debe estar entre 1 y 5.';
