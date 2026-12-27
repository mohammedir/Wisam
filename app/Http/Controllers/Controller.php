<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\Xlsx;

abstract class Controller
{
    /** الشهر المختار في الصفحة، وإلا فالشهر الحالي. */
    protected function month(): string
    {
        $month = (string) request('month');

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : date('Y-m');
    }

    protected function excel(array $sheets, string $name)
    {
        $book = new Xlsx(Setting::get('center_name', config('app.name')), config('center.currencies')[Setting::get('currency', 'SAR')][2]);
        $data = $book->build($sheets);

        return response()->streamDownload(function () use ($data) {
            echo $data;
        }, $name.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    protected function day(string $key, string $default): string
    {
        $value = (string) request($key);

        return preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : $default;
    }
}
