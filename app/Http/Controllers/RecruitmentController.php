<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\JobPosition;
use App\Services\ContactExcelService;
use App\Services\NotificationService;
use Illuminate\Http\Request;

/**
 * استخدام — موقعیت‌های شغلی (فرم‌ساز پیشرفته) + رزومه‌ها + پیام دعوت به همکاری
 */
class RecruitmentController extends Controller
{
    /* ==================== موقعیت‌های شغلی + فرم‌ساز ==================== */

    public function positions()
    {
        return view('recruitment.positions', [
            'positions' => JobPosition::withCount('applications')->orderBy('title')->get(),
            'fieldTypes' => JobPosition::FIELD_TYPES,
        ]);
    }

    public function storePosition(Request $r)
    {
        $data = $r->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string',
            'form_schema' => 'nullable|string',   // JSON از فرم‌ساز
            'active' => 'nullable|boolean',
            'is_public' => 'nullable|boolean',
        ]);
        $schema = $this->parseSchema($data['form_schema'] ?? '');
        if ($schema === null) return back()->with('err', 'ساختار فرم نامعتبر است.');

        JobPosition::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'form_schema' => $schema,
            'active' => $r->boolean('active', true),
            'is_public' => $r->boolean('is_public', true),
        ]);
        return back()->with('ok', 'موقعیت شغلی ساخته شد.');
    }

    public function editPosition(JobPosition $position)
    {
        return view('recruitment.position-edit', [
            'position' => $position,
            'fieldTypes' => JobPosition::FIELD_TYPES,
        ]);
    }

    public function updatePosition(Request $r, JobPosition $position)
    {
        $data = $r->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string',
            'form_schema' => 'nullable|string',
            'active' => 'nullable|boolean',
            'is_public' => 'nullable|boolean',
        ]);
        $schema = $this->parseSchema($data['form_schema'] ?? '');
        if ($schema === null) return back()->with('err', 'ساختار فرم نامعتبر است.');

        $position->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'form_schema' => $schema,
            'active' => $r->boolean('active', true),
            'is_public' => $r->boolean('is_public', true),
        ]);
        return back()->with('ok', 'موقعیت شغلی به‌روزرسانی شد.');
    }

    public function destroyPosition(JobPosition $position)
    {
        $position->delete();
        return redirect()->route('recruitment.positions')->with('ok', 'موقعیت شغلی حذف شد.');
    }

    /* ==================== ثبت رزومه (پنل داخلی) ==================== */

    public function applyForm(JobPosition $position)
    {
        return view('recruitment.apply', ['position' => $position]);
    }

    public function storeApplication(Request $r, JobPosition $position)
    {
        return $this->saveApplication($r, $position, 'panel');
    }

    /* ==================== فرم عمومی (بدون لاگین) ==================== */

    public function publicForm(JobPosition $position)
    {
        abort_unless($position->active && $position->is_public, 404);
        return view('recruitment.apply-public', ['position' => $position]);
    }

    public function publicStore(Request $r, JobPosition $position)
    {
        abort_unless($position->active && $position->is_public, 404);
        return $this->saveApplication($r, $position, 'public');
    }

    private function saveApplication(Request $r, JobPosition $position, string $source)
    {
        $base = $r->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:15',
            'national_code' => 'nullable|string|max:10',
            'city' => 'nullable|string|max:100',
        ]);
        $base['phone'] = ContactExcelService::normalizePhone($base['phone'] ?? '') ?: null;
        $base['national_code'] = \App\Services\AttendanceImportService::normalizeDigits((string) ($base['national_code'] ?? '')) ?: null;

        // پاسخ فیلدهای فرم‌ساز
        $answers = [];
        foreach ($position->form_schema ?? [] as $field) {
            $key = $field['key'];
            $val = $r->input('f_' . $key);
            if (($field['type'] ?? '') === 'checkbox') $val = array_values(array_filter((array) $val, fn ($v) => $v !== null && $v !== ''));
            if (($field['type'] ?? '') === 'file' && $r->hasFile('f_' . $key)) {
                $f = $r->file('f_' . $key);
                $val = $f->store('resumes', 'local');
            }
            if (!empty($field['required']) && ($val === null || $val === '' || $val === [])) {
                return back()->withInput()->with('err', "فیلد «{$field['label']}» الزامی است.");
            }
            $answers[$key] = ['label' => $field['label'], 'type' => $field['type'] ?? 'text', 'value' => $val];
        }

        // ضدتکراری: کد ملی → موبایل (برای همان موقعیت)
        $dupQ = JobApplication::where('job_position_id', $position->id);
        $dup = null;
        if ($base['national_code']) $dup = (clone $dupQ)->where('national_code', $base['national_code'])->first();
        if (!$dup && $base['phone']) $dup = (clone $dupQ)->where('phone', $base['phone'])->first();

        if ($dup) {
            $dup->update($base + ['answers' => $answers]);
            $msg = 'رزومه قبلی شما برای این موقعیت به‌روزرسانی شد.';
        } else {
            JobApplication::create($base + [
                'job_position_id' => $position->id,
                'answers' => $answers,
                'source' => $source,
            ]);
            $msg = 'رزومه با موفقیت ثبت شد.';
        }

        if ($source === 'public') {
            return view('recruitment.thanks', ['position' => $position, 'msg' => $msg]);
        }
        return redirect()->route('recruitment.applications', ['position' => $position->id])->with('ok', $msg);
    }

    /* ==================== بانک رزومه‌ها ==================== */

    public function applications(Request $r)
    {
        $q = JobApplication::with('position');
        if ($r->filled('position')) $q->where('job_position_id', $r->position);
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('search')) {
            $s = trim($r->search);
            $q->where(fn ($w) => $w->where('first_name', 'like', "%$s%")->orWhere('last_name', 'like', "%$s%")
                ->orWhere('phone', 'like', "%$s%")->orWhere('city', 'like', "%$s%"));
        }
        return view('recruitment.applications', [
            'applications' => $q->orderByDesc('id')->paginate((int) \App\Services\Branding::get('pagination_per_page'))->withQueryString(),
            'positions' => JobPosition::orderBy('title')->get(),
            'statuses' => JobApplication::STATUSES,
        ]);
    }

    public function showApplication(JobApplication $application)
    {
        return view('recruitment.application-show', [
            'application' => $application->load('position'),
            'statuses' => JobApplication::STATUSES,
        ]);
    }

    public function updateApplication(Request $r, JobApplication $application)
    {
        $r->validate([
            'status' => 'required|in:' . implode(',', array_keys(JobApplication::STATUSES)),
            'rating' => 'nullable|integer|min:1|max:5',
            'admin_notes' => 'nullable|string',
        ]);
        $application->update($r->only('status', 'rating', 'admin_notes'));
        return back()->with('ok', 'وضعیت رزومه به‌روزرسانی شد.');
    }

    public function destroyApplication(JobApplication $application)
    {
        $application->delete();
        return redirect()->route('recruitment.applications')->with('ok', 'رزومه حذف شد.');
    }

    /** پیام دعوت به همکاری — تکی یا گروهی */
    public function invite(Request $r)
    {
        $r->validate([
            'ids' => 'required|array|min:1',
            'message' => 'required|string|max:600',
        ]);
        $sent = 0;
        foreach (JobApplication::whereIn('id', $r->ids)->get() as $app) {
            if (!$app->phone) continue;
            $msg = strtr($r->message, [
                '{name}' => $app->full_name,
                '{position}' => $app->position->title ?? '',
            ]);
            NotificationService::send(['kavenegar'], $msg, [
                'type' => 'job_applicant', 'id' => $app->id,
                'name' => $app->full_name, 'phone' => $app->phone,
            ], $r->user()?->id);
            $app->update(['status' => 'invited', 'invited_at' => now()]);
            $sent++;
        }
        return back()->with('ok', "پیام دعوت به همکاری برای $sent نفر ارسال شد.");
    }

    /** دانلود فایل رزومه/مدرک آپلودشده */
    public function downloadFile(JobApplication $application, string $key)
    {
        $ans = $application->answers[$key] ?? null;
        abort_unless($ans && ($ans['type'] ?? '') === 'file' && $ans['value'], 404);
        $path = storage_path('app/' . $ans['value']);
        abort_unless(file_exists($path), 404);
        return response()->download($path, $application->full_name . '-' . basename($path));
    }

    /* ---------------- helpers ---------------- */

    /** پارس و اعتبارسنجی اسکیمای فرم‌ساز */
    private function parseSchema(string $json): ?array
    {
        if (trim($json) === '') return [];
        $arr = json_decode($json, true);
        if (!is_array($arr)) return null;
        $out = [];
        $seen = [];
        foreach ($arr as $f) {
            if (empty($f['label'])) continue;
            $key = $f['key'] ?? \Illuminate\Support\Str::slug($f['label'], '_');
            if ($key === '' || isset($seen[$key])) $key = $key . '_' . (count($seen) + 1);
            $seen[$key] = true;
            $out[] = [
                'key' => $key,
                'label' => (string) $f['label'],
                'type' => in_array($f['type'] ?? 'text', array_keys(JobPosition::FIELD_TYPES)) ? $f['type'] : 'text',
                'required' => !empty($f['required']),
                'options' => array_values(array_filter(array_map('trim', (array) ($f['options'] ?? [])))),
                'placeholder' => (string) ($f['placeholder'] ?? ''),
                'section' => (string) ($f['section'] ?? ''),
            ];
        }
        return $out;
    }
}
