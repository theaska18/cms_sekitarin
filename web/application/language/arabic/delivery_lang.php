<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$lang['sek_delivery_fee_heading'] = 'رسوم التوصيل';
$lang['delivery_intro'] = 'تُحسب رسوم التوصيل بواسطة النظام من مسافة مسار OSRM دون ذكاء اصطناعي. المناطق الخاصة تستخدم رسوم التوصيل الخاصة في قائمة المناطق.';
$lang['delivery_title'] = 'التعريفة العامة للتوصيل';
$lang['delivery_formula_note'] = 'الصيغة: الرسوم الأساسية + (مسافة المسار مقربة لأعلى حسب الخطوة × الرسوم لكل كم)، ثم تقييدها بالحد الأدنى/الأقصى وتقريبها لأعلى.';
$lang['delivery_base_fee'] = 'الرسوم الأساسية';
$lang['delivery_per_km'] = 'الرسوم لكل كم';
$lang['delivery_step_km'] = 'خطوة المسافة (كم)';
$lang['delivery_min_fee'] = 'الحد الأدنى للرسوم';
$lang['delivery_max_fee'] = 'الحد الأقصى للرسوم';
$lang['delivery_round_to'] = 'التقريب لأعلى إلى';
$lang['delivery_rush_multiplier'] = 'مضاعف ساعات الذروة';
$lang['delivery_rush_hint'] = 'المضاعف أقل من 1 معطل؛ والقيم أكبر من 1 تطبق بين 06:00–09:00 و16:00–19:30 بتوقيت المزود. المناطق الخاصة تحتفظ برسومها الثابتة.';
$lang['delivery_areas_title'] = 'المناطق الخاصة (المناطق)';
$lang['delivery_areas_hint'] = 'المناطق النشطة ذات الرسوم الخاصة تستخدم تلك الرسوم الثابتة إذا كانت نقطة الوجهة داخل مضلعها.';
$lang['delivery_areas_empty'] = 'لا توجد مناطق برسوم توصيل خاصة بعد.';
$lang['delivery_area_fee'] = 'الرسوم الخاصة';
$lang['delivery_manage_areas'] = 'إدارة المناطق';
$lang['delivery_edit'] = 'تعديل';
$lang['delivery_save'] = 'حفظ الإعدادات';
$lang['delivery_saved'] = 'تم حفظ إعدادات رسوم التوصيل.';
$lang['delivery_save_failed'] = 'تعذر حفظ الإعدادات.';
$lang['delivery_error_numbers'] = 'يجب أن تكون القيم أرقامًا موجبة صالحة.';
$lang['delivery_error_range'] = 'لا يمكن أن يتجاوز الحد الأدنى الحد الأقصى.';
$lang['delivery_error_rush'] = 'يجب أن يكون المضاعف بين 1 و5.';
