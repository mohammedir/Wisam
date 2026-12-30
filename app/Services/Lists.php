<?php

namespace App\Services;

use App\Models\ListItem;

/** القوائم المنسدلة التي يديرها المركز من صفحة «قوائم النظام». */
class Lists
{
    public const LISTS = [
        'expenses' => ['بنود المصروفات', 'تظهر عند تسجيل مصروف، مثل: مصاريف إدارية.'],
        'methods' => ['طرق الدفع', 'تظهر عند استلام دفعة من طالب أو الدفع لمدرس.'],
        'types' => ['أنواع الحصص', 'تظهر عند حجز قاعة.'],
        'grades' => ['الصفوف الدراسية', 'تظهر اقتراحات عند كتابة صف الطالب.'],
        'areas' => ['مناطق السكن', 'تظهر اقتراحات عند كتابة سكن الطالب.'],
    ];

    private static ?array $cache = null;

    /** كل بنود القائمة، بما فيها الموقوفة. */
    public static function items(string $list): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (ListItem::orderBy('id')->get() as $item) {
                self::$cache[$item->list][$item->key] = $item;
            }
        }

        return self::$cache[$list] ?? [];
    }

    public static function forget(): void
    {
        self::$cache = null;
    }

    /** البنود المتاحة للاختيار: المفتاح ثم الاسم. */
    public static function options(string $list): array
    {
        return array_map(fn ($i) => $i->name, array_filter(self::items($list), fn ($i) => $i->active));
    }

    /** المفاتيح المسموح بها عند الحفظ. */
    public static function keys(string $list): array
    {
        return array_map('strval', array_keys(self::options($list)));
    }

    /** اسم البند حتى لو أُوقف، لأنه قد يظهر في سجلات قديمة. */
    public static function name(string $list, ?string $key): string
    {
        return self::items($list)[$key]->name ?? (string) $key;
    }

    /** طرق الدفع التي تحتاج إلى اسم الحساب المحوَّل منه. */
    public static function accounts(): array
    {
        return array_values(array_map(fn ($i) => $i->key, array_filter(self::items('methods'), fn ($i) => $i->needs_account)));
    }
}
