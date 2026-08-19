<?php

namespace App\Http\Controllers;

use App\Models\Machine;
use App\Models\MachineAttribute;
use App\Models\MachineAttributeGroup;
use App\Models\MachineRepair;
use App\Models\Personnel;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

class MachineController extends Controller
{
    public function index(Request $r)
    {
        $q = Machine::withCount(['repairs', 'groups']);
        if ($r->filled('search')) $q->where('name', 'like', '%' . $r->search . '%');
        if ($r->filled('status')) $q->where('status', $r->status);
        return view('machines.index', [
            'machines' => $q->orderBy('name')->paginate(24)->withQueryString(),
            'dueServices' => \App\Models\MachineService::dueSoon(7),   // 🔔 سرویس‌های سررسیدشده/نزدیک
        ]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:150', 'code' => 'nullable|string|max:50',
            'category' => 'nullable|string|max:100', 'location' => 'nullable|string|max:150',
            'status' => 'required|in:active,repairing,inactive', 'description' => 'nullable|string',
        ]);
        $m = Machine::create($data);
        return redirect()->route('machines.show', $m)->with('ok', 'دستگاه ثبت شد — حالا مشخصات فنی آن را اضافه کنید.');
    }

    public function show(Machine $machine)
    {
        $machine->load(['groups.attributes_', 'repairs.technician', 'repairs.stockTransactions.item',
                        'stockTransactions.item', 'stockTransactions.takenBy', 'services']);
        return view('machines.show', [
            'machine' => $machine,
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(['id', 'first_name', 'last_name', 'code']),
        ]);
    }

    public function update(Request $r, Machine $machine)
    {
        $data = $r->validate([
            'name' => 'required|string|max:150', 'code' => 'nullable|string|max:50',
            'category' => 'nullable|string|max:100', 'location' => 'nullable|string|max:150',
            'status' => 'required|in:active,repairing,inactive', 'description' => 'nullable|string',
        ]);
        $machine->update($data);
        return back()->with('ok', 'اطلاعات دستگاه به‌روزرسانی شد.');
    }

    public function destroy(Machine $machine)
    {
        $machine->delete();
        return redirect()->route('machines.index')->with('ok', 'دستگاه و تمام مشخصات و سوابق آن حذف شد.');
    }

    /** کپی کامل دستگاه با همه گروه‌ها و فیلدهای مشخصات */
    public function copy(Machine $machine)
    {
        $new = $machine->replicate();
        $new->name = $machine->name . ' (کپی)';
        $new->code = $machine->code ? $machine->code . '-COPY' : null;
        $new->save();

        foreach ($machine->groups as $g) {
            $ng = $new->groups()->create(['title' => $g->title, 'sort' => $g->sort]);
            foreach ($g->attributes_ as $a) {
                $ng->attributes_()->create([
                    'title' => $a->title, 'value' => $a->value, 'unit' => $a->unit, 'sort' => $a->sort,
                ]);
            }
        }
        return redirect()->route('machines.show', $new)->with('ok', 'کپی دستگاه با تمام مشخصات ساخته شد.');
    }

    /* ---------------- گروه‌های مشخصات (عنوان دلخواه مثل «خورشیدی») ---------------- */

    public function storeGroup(Request $r, Machine $machine)
    {
        $r->validate(['title' => 'required|string|max:150']);
        $machine->groups()->create(['title' => $r->title, 'sort' => (int)$machine->groups()->max('sort') + 1]);
        return back()->with('ok', 'گروه مشخصات «' . $r->title . '» اضافه شد — حالا فیلدهای جزئیات را وارد کنید.');
    }

    public function updateGroup(Request $r, MachineAttributeGroup $group)
    {
        $r->validate(['title' => 'required|string|max:150']);
        $group->update(['title' => $r->title]);
        return back()->with('ok', 'عنوان گروه ویرایش شد.');
    }

    public function destroyGroup(MachineAttributeGroup $group)
    {
        $group->delete();
        return back()->with('ok', 'گروه مشخصات و فیلدهای آن حذف شد.');
    }

    /* ---------------- فیلدهای جزئیات (عنوان + مقدار + واحد) ---------------- */

    public function storeAttribute(Request $r, MachineAttributeGroup $group)
    {
        $r->validate(['title' => 'required|string|max:150', 'value' => 'nullable|string|max:300', 'unit' => 'nullable|string|max:30']);
        $group->attributes_()->create([
            'title' => $r->title, 'value' => $r->value, 'unit' => $r->unit,
            'sort' => (int)$group->attributes_()->max('sort') + 1,
        ]);
        return back()->with('ok', 'فیلد «' . $r->title . '» اضافه شد.');
    }

    public function updateAttribute(Request $r, MachineAttribute $attribute)
    {
        $r->validate(['title' => 'required|string|max:150', 'value' => 'nullable|string|max:300', 'unit' => 'nullable|string|max:30']);
        $attribute->update(['title' => $r->title, 'value' => $r->value, 'unit' => $r->unit]);
        return back()->with('ok', 'فیلد به‌روزرسانی شد.');
    }

    public function destroyAttribute(MachineAttribute $attribute)
    {
        $attribute->delete();
        return back()->with('ok', 'فیلد حذف شد.');
    }

    /* ---------------- تعمیرات ---------------- */

    /* ================= سرویس دوره‌ای برنامه‌ریزی‌شده (PM) ================= */

    public function storeService(Request $r, Machine $machine)
    {
        $data = $r->validate([
            'title' => 'required|string|max:200',
            'interval_days' => 'required|integer|min:1|max:3650',
            'last_done_jdate' => 'nullable|string|max:12',
            'notes' => 'nullable|string',
        ], [], ['title' => 'شرح سرویس', 'interval_days' => 'بازه تکرار']);

        $svc = new \App\Models\MachineService($data + ['machine_id' => $machine->id, 'active' => true]);
        $svc->syncDates($data['last_done_jdate'] ?? null);
        $svc->save();

        return back()->with('ok', "سرویس دوره‌ای «{$svc->title}» ثبت شد — سررسید بعدی: {$svc->next_due_jdate}");
    }

    public function updateService(Request $r, \App\Models\MachineService $service)
    {
        $data = $r->validate([
            'title' => 'required|string|max:200',
            'interval_days' => 'required|integer|min:1|max:3650',
            'last_done_jdate' => 'nullable|string|max:12',
            'notes' => 'nullable|string',
        ]);
        $service->fill($data + ['active' => $r->boolean('active', true)]);
        $service->syncDates($data['last_done_jdate'] ?? null);
        $service->save();
        return back()->with('ok', 'سرویس دوره‌ای ویرایش شد.');
    }

    /** ثبت «انجام شد» سرویس: آخرین انجام = امروز، سررسید بعدی خودکار */
    public function doneService(\App\Models\MachineService $service)
    {
        $service->markDone();
        return back()->with('ok', "انجام سرویس «{$service->title}» ثبت شد — سررسید بعدی: {$service->next_due_jdate}");
    }

    public function destroyService(\App\Models\MachineService $service)
    {
        $service->delete();
        return back()->with('ok', 'سرویس دوره‌ای حذف شد.');
    }

    public function storeRepair(Request $r, Machine $machine)
    {
        $r->validate([
            'jdate' => 'required', 'title' => 'required|string|max:200',
            'description' => 'nullable|string', 'technician_id' => 'nullable|exists:personnel,id',
            'reported_by' => 'nullable|string|max:100', 'cost' => 'nullable|numeric|min:0',
            'downtime_minutes' => 'nullable|integer|min:0',
            'quality_rating' => 'nullable|in:excellent,good,average,poor',
        ]);
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($r->jdate));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) {
            return back()->withErrors(['jdate' => 'تاریخ شمسی نامعتبر است.']);
        }
        $date = (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon();

        $machine->repairs()->create([
            'date' => $date, 'jdate' => $j,
            'title' => $r->title, 'description' => $r->description,
            'technician_id' => $r->technician_id, 'reported_by' => $r->reported_by,
            'cost' => (float)$r->input('cost', 0),
            'downtime_minutes' => (int)$r->input('downtime_minutes', 0),
            'quality_rating' => $r->quality_rating, 'notes' => $r->notes,
        ]);
        return back()->with('ok', 'سابقه تعمیر ثبت شد.');
    }

    public function updateRepair(Request $r, MachineRepair $repair)
    {
        $r->validate(['title' => 'required|string|max:200']);
        $repair->update($r->only(['title', 'description', 'reported_by', 'cost', 'downtime_minutes', 'quality_rating', 'notes', 'technician_id']));
        return back()->with('ok', 'سابقه تعمیر ویرایش شد.');
    }

    public function destroyRepair(MachineRepair $repair)
    {
        $repair->delete();
        return back()->with('ok', 'سابقه تعمیر حذف شد.');
    }
}
