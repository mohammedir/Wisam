<?php

namespace App\Http\Controllers;

use App\Services\Finance;
use App\Services\Reports;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Finance $finance)
    {
        [$from, $to] = $this->range();

        return view('reports', ['from' => $from, 'to' => $to, 'r' => $finance->report($from, $to)]);
    }

    public function center()
    {
        [$from, $to] = $this->range();

        return view('exports', ['from' => $from, 'to' => $to]);
    }

    /** الأقسام نفسها تخرج ملف Excel أو صفحة جاهزة للطباعة. */
    public function download(Request $request, Reports $reports)
    {
        $request->validate(['parts' => 'nullable|array', 'parts.*' => 'in:'.implode(',', array_keys(Reports::PARTS)), 'preset' => 'nullable|in:custom,'.implode(',', array_keys(Reports::PRESETS))]);
        [$from, $to] = $this->range();
        $preset = $request->input('preset', 'custom');
        $parts = $preset === 'custom' ? $request->input('parts', []) : Reports::PRESETS[$preset][2];
        if (! $parts) {
            return redirect()->route('reports.center', ['from' => $from, 'to' => $to])->withErrors(['parts' => 'اختر قسماً واحداً على الأقل.']);
        }
        $title = $preset === 'custom' ? 'تقرير مخصص' : Reports::PRESETS[$preset][0];
        $sheets = $reports->build($parts, $from, $to);
        if ($request->input('format') === 'print') {
            return view('print', compact('title', 'sheets', 'from', 'to'));
        }

        return $this->excel($sheets, $title.' '.$from.' '.$to);
    }

    private function range(): array
    {
        $from = $this->day('from', date('Y-m-01'));
        $to = $this->day('to', date('Y-m-t'));

        return $from <= $to ? [$from, $to] : [$to, $from];
    }
}
