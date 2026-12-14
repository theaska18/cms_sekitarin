<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_ai_config_heading'] = 'إعدادات الذكاء الاصطناعي';
$lang['sek_ai_config_description'] = 'اربط مزود ذكاء اصطناعي متوافق مع OpenAI لمراجعة طلبات التحقق من الهوية تلقائيًا.';
$lang['sek_ai_config_focus'] = 'رابط المزود ومفتاح API والطراز ومفتاح التحقق التلقائي.';
$lang['ai_intro'] = 'يمكن للذكاء الاصطناعي مراجعة التحقق من الهوية فور الإرسال. إذا كان معطلاً أو غير مهيأ أو حدث خطأ، يبقى الطلب في قائمة المراجعة اليدوية.';
$lang['ai_provider_title'] = 'مزود الذكاء الاصطناعي';
$lang['ai_provider_hint'] = 'استخدم نقطة نهاية chat completions متوافقة مع OpenAI. أدخل الرابط الأساسي أو رابط /chat/completions الكامل.';
$lang['ai_api_url'] = 'رابط API';
$lang['ai_api_url_hint'] = 'الرابط الأساسي أو نقطة النهاية الكاملة.';
$lang['ai_api_key'] = 'مفتاح API';
$lang['ai_api_key_hint'] = 'يُخزن المفتاح مشفرًا ولا يظهر كاملاً مرة أخرى.';
$lang['ai_api_key_keep'] = 'اتركه فارغًا للاحتفاظ بالمفتاح المحفوظ.';
$lang['ai_api_key_missing'] = 'لا يوجد مفتاح محفوظ.';
$lang['ai_model'] = 'الطراز';
$lang['ai_model_hint'] = 'اسم الطراز كما يطلبه المزود.';
$lang['ai_model_custom'] = 'اكتب اسم الطراز أو اختر اقتراحًا.';
$lang['ai_verify_toggle'] = 'التحقق من طلبات الهوية الجديدة بالذكاء الاصطناعي';
$lang['ai_verify_hint'] = 'عند الإيقاف تنتظر كل الطلبات المراجعة اليدوية.';
$lang['ai_save'] = 'حفظ الإعدادات';
$lang['ai_test'] = 'اختبار الاتصال';
$lang['ai_test_hint'] = 'احفظ أولاً ثم اختبر. يستخدم الاختبار المفتاح المحفوظ.';
$lang['ai_last_check'] = 'آخر اختبار';
$lang['ai_never'] = 'لم يُختبر بعد';
$lang['ai_enabled_badge'] = 'التحقق بالذكاء الاصطناعي مفعّل';
$lang['ai_disabled_badge'] = 'التحقق بالذكاء الاصطناعي معطّل';
$lang['ai_fallback_note'] = 'إذا فشل طلب الذكاء الاصطناعي أو انتهت مهلته أو كانت الإجابة غير واضحة، يبقى الطلب للمراجعة اليدوية.';
$lang['ai_status_saved'] = 'تم حفظ إعدادات الذكاء الاصطناعي.';
$lang['ai_status_save_failed'] = 'تعذر حفظ إعدادات الذكاء الاصطناعي.';
$lang['ai_status_test_ok'] = 'نجح اختبار الاتصال.';
$lang['ai_status_test_failed'] = 'فشل اختبار الاتصال.';
$lang['ai_error_api_url_invalid'] = 'يجب أن يبدأ رابط API بـ http:// أو https://.';
$lang['ai_error_api_url_required'] = 'رابط API مطلوب عند تفعيل التحقق.';
$lang['ai_error_model_required'] = 'الطراز مطلوب عند تفعيل التحقق.';
$lang['ai_error_api_key_required'] = 'مفتاح API مطلوب عند تفعيل التحقق.';
$lang['ai_redirect_note'] = 'الحفظ أو الاختبار يعيد تحميل هذه الصفحة.';
$lang['ai_confidence_note'] = 'تُقبل الطلبات تلقائيًا فقط عندما يكون الطراز واثقًا؛ النتائج غير الواضحة تُراجع يدويًا.';

$lang['ai_provider_vendor'] = 'المزود';
$lang['ai_vendor_custom'] = 'مخصص / أخرى';
$lang['ai_vendor_hint'] = 'اختر مزودًا لملء رابط API تلقائيًا. اختر مخصصًا لإدخال رابط آخر متوافق مع OpenAI.';
$lang['ai_vendor_url_hint'] = 'يُملأ تلقائيًا للمزود المعروف؛ قابل للتعديل فقط لمخصص أو Ollama.';
$lang['ai_vision_warning'] = 'يتطلب التحقق من الهوية نموذجًا قادرًا على قراءة الصور (image_url). النماذج النصية ستفشل وتعود للمراجعة اليدوية.';

$lang['ai_load_models'] = 'تحميل الطرازات من API';
$lang['ai_models_loading'] = 'جارٍ تحميل الطرازات…';
$lang['ai_models_loaded_suffix'] = 'طراز تم العثور عليه.';
$lang['ai_models_error'] = 'تعذر تحميل الطرازات.';

$lang['ai_model_select_placeholder'] = 'اختر الطراز';
$lang['ai_model_custom_option'] = 'أخرى / كتابة يدوية…';

$lang['ai_price_title'] = 'سعر الطلب الأولي بالذكاء الاصطناعي';
$lang['ai_price_toggle'] = 'دع الذكاء الاصطناعي يقترح سعر الطلب الأولي';
$lang['ai_price_hint'] = 'عند المتابعة إلى مراجعة الطلب، يملأ الذكاء الاصطناعي السعر الأولي من المسافة والمدة والتضاريس والمدينة والدولة. يمكن للطالب تغييره.';
$lang['ai_price_note'] = 'يستخدم نفس المزود والطراز أعلاه. إذا كان الذكاء الاصطناعي معطلاً أو فشل، يستخدم التطبيق تقديرًا أساسيًا للمسافة.';

$lang['ai_route_title'] = 'مسار المسافة والمدة';
$lang['ai_route_hint'] = 'يتم حساب المسافة والمدة في الخادم حتى لا يمكن للتطبيق تزوير رحلة قصيرة. اترك الحقل فارغًا لاستخدام خادم OSRM العام.';
$lang['ai_route_url'] = 'خادم التوجيه (عنوان OSRM الأساسي)';
$lang['ai_route_note'] = 'استضافة OSRM خاصة تتجنب حد الخادم العام. إذا تعذر الوصول إلى خادم التوجيه يستخدم الخادم تقديرًا بخط مستقيم.';

$lang['ai_place_title'] = 'التحقق من اسم المنطقة';
$lang['ai_place_hint'] = 'قبل أن يعيد الذكاء الاصطناعي تسمية المنطقة أو أرشفتها، يتحقق العامل من الاسم عبر مصادر الخرائط.';
$lang['ai_place_provider'] = 'مصدر الخريطة';
$lang['ai_place_osm'] = 'OpenStreetMap';
$lang['ai_place_google'] = 'Google Places';
$lang['ai_place_foursquare'] = 'Foursquare';
$lang['ai_place_key'] = 'مفتاح API للخرائط';
$lang['ai_place_key_hint'] = 'اتركه فارغًا للاحتفاظ بالمفتاح. OSM لا يحتاج مفتاحًا.';
$lang['ai_delivery_title'] = 'رسوم التوصيل (النظام، بدون ذكاء اصطناعي)';
$lang['ai_delivery_hint'] = 'التعريفة العامة من مسافة المسار: رسوم أساسية + (المسافة مقربة لأعلى حسب الخطوة × الرسوم لكل كم)، مع حد أدنى/أقصى وتقريب. لا يُستخدم الذكاء الاصطناعي. المناطق الخاصة تستخدم حقل "رسوم التوصيل الخاصة" في قائمة المناطق.';
$lang['ai_delivery_base_fee'] = 'الرسوم الأساسية';
$lang['ai_delivery_per_km'] = 'الرسوم لكل كم';
$lang['ai_delivery_step_km'] = 'خطوة المسافة (كم)';
$lang['ai_delivery_min_fee'] = 'الحد الأدنى للرسوم';
$lang['ai_delivery_max_fee'] = 'الحد الأقصى للرسوم';
$lang['ai_delivery_round_to'] = 'التقريب لأعلى إلى';
$lang['ai_delivery_rush_multiplier'] = 'مضاعف ساعات الذروة';
$lang['ai_delivery_rush_hint'] = 'القيم أقل من 1 تُعد معطلة؛ القيم أكبر من 1 تضاعف الرسوم بين 06:00–09:00 و16:00–19:30 بتوقيت المزود. المناطق الخاصة تحتفظ برسومها الثابتة.';
$lang['ai_error_delivery_numbers'] = 'يجب أن تكون قيم رسوم التوصيل أرقامًا موجبة صالحة.';
$lang['ai_error_delivery_range'] = 'لا يمكن أن يتجاوز الحد الأدنى للرسوم الحد الأقصى.';
$lang['ai_error_delivery_rush'] = 'يجب أن يكون المضاعف بين 1 و5.';
