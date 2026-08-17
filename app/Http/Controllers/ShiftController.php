<?php

namespace App\Http\Controllers;

use App\Models\ShiftPattern;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function index()
    {
        return view('shifts.index', [
            'patterns' => ShiftPattern::withCount('assignments')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:50|unique:shift_patterns,code',
            'type' => 'required|in:fixed,cycle_12_24,cycle_48_48,offshore_20_10,rotating_8h,custom',
            'description' => 'nullable|string',
        ]);
        $data['config'] = $this->buildConfig($r);
        ShiftPattern::create($data);
        return back()->with('ok', 'الگوی شیفت ایجاد شد.');
    }

    public function update(Request $r, ShiftPattern $pattern)
    {
        $data = $r->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:50|unique:shift_patterns,code,' . $pattern->id,
            'type' => 'required|in:fixed,cycle_12_24,cycle_48_48,offshore_20_10,rotating_8h,custom',
            'description' => 'nullable|string',
        ]);
        $data['config'] = $this->buildConfig($r);
        $data['active'] = $r->boolean('active', true);
        $pattern->update($data);
        return back()->with('ok', 'الگوی شیفت به‌روزرسانی شد.');
    }

    public function destroy(ShiftPattern $pattern)
    {
        if ($pattern->assignments()->exists()) {
            return back()->with('err', 'این الگو به پرسنل تخصیص داده شده و قابل حذف نیست؛ آن را غیرفعال کنید.');
        }
        $pattern->delete();
        return back()->with('ok', 'الگوی شیفت حذف شد.');
    }

    private function buildConfig(Request $r): array
    {
        $cfg = [];
        foreach (['start', 'end', 'day_start', 'day_end', 'night_start', 'night_end', 'switch_time', 'anchor_date'] as $k) {
            if ($r->filled("config.$k")) $cfg[$k] = $r->input("config.$k");
        }
        if ($r->filled('config.week_offset')) $cfg['week_offset'] = (int)$r->input('config.week_offset');
        if ($r->filled('config.night_team')) $cfg['night_team'] = (bool)$r->input('config.night_team');
        return $cfg;
    }
}
