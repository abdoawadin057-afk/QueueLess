<?php
function get_departments_by_slug(string $slug, string $fallbackCsv = ''): array {
    $map = [
        'hospital' => ['طوارئ', 'جراحة', 'أطفال', 'باطنة', 'أشعة', 'عظام'],
        'clinic'   => ['كشف عام', 'تحاليل', 'متابعة', 'باطنة', 'أطفال', 'عظام', 'جلدية'],
        'bank'     => ['خدمة العملاء', 'الخزينة', 'القروض', 'البطاقات', 'التحويلات', 'الحسابات'],
        'gov'      => ['الاستعلامات', 'الأوراق الرسمية', 'السداد', 'الأحوال المدنية', 'التراخيص', 'الشكاوى'],
    ];

    if (isset($map[$slug])) {
        return $map[$slug];
    }

    $parts = array_filter(array_map('trim', explode('،', str_replace(',', '،', $fallbackCsv))));
    return !empty($parts) ? array_values($parts) : ['عام'];
}