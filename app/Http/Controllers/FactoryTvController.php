<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Cheque;
use App\Models\Machine;
use App\Models\MachineService;
use App\Models\ProductionBatch;
use App\Models\WeighbridgeRecord;
use Morilog\Jalali\Jalalian;

/**
 * 📺 داشبورد TV کارخانه — صفحه تمام‌نمایش برای مانیتور سالن:
 * تناژ امروز/ماه، حاضرین، بچ‌های در جریان، وضعیت دستگاه‌ها، سررسیدها
 * بروزرسانی خودکار هر ۶۰ ثانیه — با کلید نمایش عمومی (بدون لاگین برای مانیتور سالن)
 */
class FactoryTvController extends Controller
{
    public function index()
    {
        return view('tv.index', ['data' => $this->collect()]);
    }

    /** JSON برای رفرش خودکار صفحه TV */
    public function data()
    {
        return response()->json($this->collect());
    }

    private function collect(): array
    {
        $today = now()->toDateString();
        $now = Jalalian::now();
        $monthPrefix = $now->format('Y/m');

        $todayIn = WeighbridgeRecord::where('direction', 'in')->whereDate('date', $today);
        $monthIn = WeighbridgeRecord::where('direction', 'in')->where('jdate', 'like', $monthPrefix . '%');

        $attendance = AttendanceRecord::whereDate('date', $today)->get();

        $openBatches = ProductionBatch::where('status', 'open')->orderByDesc('id')->take(5)->get()
            ->map(fn ($b) => ['no' => $b->batch_no, 'fish' => (float) $b->fish_input_kg, 'meal' => $b->mealKg()]);

        $machines = Machine::get(['id', 'name', 'status']);
        $dueServices = MachineService::dueSoon(3);
        $dueCheques = Cheque::dueSoon(3);

        return [
            'time'          => $now->format('H:i — l d B Y'),
            'today_tonnage' => round((float) (clone $todayIn)->sum('net_weight') / 1000, 1),
            'today_loads'   => (clone $todayIn)->count(),
            'month_tonnage' => round((float) $monthIn->sum('net_weight') / 1000, 1),
            'present'       => $attendance->where('day_type', 'work')->count(),
            'absent'        => $attendance->where('day_type', 'absence')->count(),
            'open_batches'  => $openBatches,
            'machines_ok'   => $machines->where('status', 'active')->count(),
            'machines_repair' => $machines->where('status', 'repairing')->count(),
            'alerts'        => array_values(array_filter([
                $dueServices->count() ? '🔧 ' . $dueServices->count() . ' سرویس دوره‌ای سررسید' : null,
                $dueCheques->count() ? '🧾 ' . $dueCheques->count() . ' چک نزدیک سررسید' : null,
                \App\Models\HseIncident::pendingTaReport()->count() ? '🦺 حادثه گزارش‌نشده به تامین اجتماعی!' : null,
            ])),
        ];
    }
}
