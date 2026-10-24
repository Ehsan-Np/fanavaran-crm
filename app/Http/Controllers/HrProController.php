<?php

namespace App\Http\Controllers;

use App\Models\HseIncident;
use App\Models\JobDescription;
use App\Models\JobDescriptionAssignment;
use App\Models\Personnel;
use App\Models\PerformanceReview;
use App\Models\PerformanceReviewItem;
use App\Models\PersonnelTraining;
use App\Models\PpeIssue;
use App\Services\PersianFileConverter;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * 👥 HR پیشرفته —
 * ① ارزیابی عملکرد (معیارها از بندهای شرح وظایف + عمومی) → پیشنهاد پاداش
 * ② HSE: حوادث کار (م۶۵ تامین اجتماعی — مهلت ۳ روز) + تجهیزات حفاظت فردی
 * ③ آموزش و گواهینامه‌ها با یادآور انقضا + چارت سازمانی تعاملی
 */
class HrProController extends Controller
{
    /* ═══════════ ① ارزیابی عملکرد ═══════════ */

    public function reviews(Request $r)
    {
        $q = PerformanceReview::with(['personnel', 'reviewer']);
        if ($r->filled('year')) $q->where('year', $r->year);
        if ($r->filled('personnel_id')) $q->where('personnel_id', $r->personnel_id);

        return view('hrpro.reviews', [
            'reviews' => $q->orderByDesc('id')->paginate(25)->withQueryString(),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'year' => (int) $r->input('year', Jalalian::now()->getYear()),
        ]);
    }

    /** شروع ارزیابی: معیارها خودکار از بندهای شرح وظایف شخص پیش‌پر می‌شوند */
    public function storeReview(Request $r)
    {
        $data = $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            'year'         => 'required|integer',
            'period'       => 'required|string|max:10',
        ], [], ['personnel_id' => 'پرسنل', 'period' => 'دوره']);

        if (PerformanceReview::where('personnel_id', $data['personnel_id'])->where('year', $data['year'])->where('period', $data['period'])->exists()) {
            return back()->with('err', 'برای این شخص در این دوره ارزیابی وجود دارد.');
        }

        // سند شرح وظایف تخصیص‌یافته به شخص (اگر باشد)
        $assignment = JobDescriptionAssignment::with('jobDescription.items')
            ->where('personnel_id', $data['personnel_id'])->latest('id')->first();

        $review = PerformanceReview::create($data + [
            'job_description_id' => $assignment?->job_description_id,
            'status'      => 'draft',
            'reviewer_id' => auth()->user()?->personnel_id,
            'jdate'       => Jalalian::now()->format('Y/m/d'),
        ]);

        // معیارها: بندهای شرح وظایف + ۳ معیار عمومی
        if ($assignment?->jobDescription) {
            foreach ($assignment->jobDescription->items as $item) {
                PerformanceReviewItem::create(['review_id' => $review->id, 'criterion' => $item->body, 'score' => 3, 'weight' => 1]);
            }
        }
        foreach (['نظم و حضور به‌موقع', 'همکاری تیمی و اخلاق حرفه‌ای', 'رعایت ایمنی و نظافت محیط کار'] as $c) {
            PerformanceReviewItem::create(['review_id' => $review->id, 'criterion' => $c, 'score' => 3, 'weight' => 1]);
        }
        $review->recalcScore();

        return redirect()->route('hrpro.reviews.show', $review)
            ->with('ok', 'ارزیابی ساخته شد — ' . ($assignment ? 'معیارها از شرح وظایف «' . $assignment->jobDescription->title . '» پیش‌پر شدند.' : 'معیارهای عمومی ثبت شد.'));
    }

    public function showReview(PerformanceReview $review)
    {
        $review->load(['personnel.jobTitle', 'items', 'reviewer', 'jobDescription']);
        return view('hrpro.review-show', ['review' => $review]);
    }

    /** ذخیره نمرات همه معیارها + پیشنهاد پاداش */
    public function saveScores(Request $r, PerformanceReview $review)
    {
        abort_if($review->status === 'final', 422, 'ارزیابی نهایی شده است.');
        foreach ((array) $r->input('scores', []) as $itemId => $score) {
            PerformanceReviewItem::where('review_id', $review->id)->where('id', $itemId)
                ->update(['score' => max(0, min(5, (float) $score)), 'weight' => max(0.1, (float) ($r->input("weights.$itemId") ?: 1)), 'note' => $r->input("notes.$itemId")]);
        }
        $review->update(['summary' => $r->input('summary'), 'bonus_suggestion' => (float) ($r->input('bonus_suggestion') ?: 0)]);
        $review->recalcScore();
        return back()->with('ok', 'نمرات ذخیره شد — نمره کل: ' . $review->fresh()->total_score . ' از ۵.');
    }

    /** نهایی‌سازی + انتقال پیشنهاد پاداش به فیش (production_bonus فیش ماه بعد به‌صورت دستی از گزارش) */
    public function finalizeReview(PerformanceReview $review)
    {
        $review->update(['status' => $review->status === 'final' ? 'draft' : 'final']);
        return back()->with('ok', $review->status === 'final'
            ? 'ارزیابی نهایی شد ✓' . ((float) $review->bonus_suggestion > 0 ? ' — پیشنهاد پاداش ' . number_format((float) $review->bonus_suggestion) . ' ریال در محاسبه حقوق قابل‌اعمال است.' : '')
            : 'ارزیابی به پیش‌نویس برگشت.');
    }

    public function destroyReview(PerformanceReview $review)
    {
        $review->items()->delete();
        $review->delete();
        return redirect()->route('hrpro.reviews')->with('ok', 'ارزیابی حذف شد.');
    }

    /* ═══════════ ② HSE ═══════════ */

    public function hse(Request $r)
    {
        $q = HseIncident::with(['personnel', 'reporter']);
        if ($r->filled('kind')) $q->where('kind', $r->kind);
        if ($r->filled('status')) $q->where('status', $r->status);

        return view('hrpro.hse', [
            'incidents' => $q->orderByDesc('id')->paginate(20)->withQueryString(),
            'pendingTa' => HseIncident::pendingTaReport(),
            'ppes' => PpeIssue::with('personnel')->orderByDesc('id')->take(60)->get(),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'stats' => [
                'total'      => HseIncident::count(),
                'injuries'   => HseIncident::where('kind', 'injury')->count(),
                'days_lost'  => (int) HseIncident::sum('days_lost'),
                'open'       => HseIncident::where('status', 'open')->count(),
            ],
        ]);
    }

    public function storeIncident(Request $r)
    {
        $data = $r->validate([
            'jdate'        => 'required|string|max:12',
            'time'         => 'nullable|string|max:8',
            'kind'         => 'required|in:injury,near_miss,property,fire',
            'severity'     => 'required|in:minor,moderate,severe,fatal',
            'personnel_id' => 'nullable|exists:personnel,id',
            'location'     => 'nullable|string|max:200',
            'description'  => 'required|string',
            'days_lost'    => 'nullable|integer|min:0',
            'actions'      => 'nullable|string',
        ], [], ['jdate' => 'تاریخ', 'kind' => 'نوع', 'description' => 'شرح حادثه']);

        $j = PersianFileConverter::toJdate($data['jdate']);
        if (!$j) return back()->with('err', 'تاریخ شمسی نامعتبر.');

        $inc = HseIncident::create($data + [
            'incident_no' => HseIncident::nextNo(),
            'jdate'       => $j,
            'days_lost'   => (int) ($data['days_lost'] ?? 0),
            'reported_by' => auth()->user()?->personnel_id,
        ]);

        $msg = "حادثه {$inc->incident_no} ثبت شد.";
        if ($inc->kind === 'injury') {
            $msg .= ' ⚠ الزام قانونی: گزارش کتبی به شعبه تامین اجتماعی ظرف ۳ روز اداری (ماده ۶۵ ق.ت.ا) — پس از ارسال، دکمه «گزارش شد» را بزنید.';
        }
        return back()->with('ok', $msg);
    }

    public function markTaReported(HseIncident $incident)
    {
        $incident->update(['reported_ta' => true, 'reported_ta_jdate' => Jalalian::now()->format('Y/m/d')]);
        return back()->with('ok', 'گزارش به تامین اجتماعی ثبت شد ✓ (م۶۵)');
    }

    public function closeIncident(HseIncident $incident)
    {
        $incident->update(['status' => $incident->status === 'open' ? 'closed' : 'open']);
        return back()->with('ok', $incident->status === 'closed' ? 'پرونده حادثه بسته شد.' : 'پرونده بازگشایی شد.');
    }

    public function destroyIncident(HseIncident $incident)
    {
        $incident->delete();
        return back()->with('ok', 'حادثه حذف شد.');
    }

    public function storePpe(Request $r)
    {
        $data = $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            'item'         => 'required|string|max:150',
            'qty'          => 'nullable|integer|min:1',
            'issue_jdate'  => 'required|string|max:12',
            'expire_jdate' => 'nullable|string|max:12',
            'note'         => 'nullable|string|max:200',
        ], [], ['item' => 'تجهیز', 'issue_jdate' => 'تاریخ تحویل']);
        $data['issue_jdate'] = PersianFileConverter::toJdate($data['issue_jdate']) ?: $data['issue_jdate'];
        $data['expire_jdate'] = PersianFileConverter::toJdate($data['expire_jdate'] ?? '') ;
        PpeIssue::create($data + ['qty' => (int) ($data['qty'] ?? 1)]);
        return back()->with('ok', 'تحویل تجهیزات حفاظت فردی ثبت شد.');
    }

    public function destroyPpe(PpeIssue $ppe)
    {
        $ppe->delete();
        return back()->with('ok', 'ردیف حذف شد.');
    }

    /* ═══════════ ③ آموزش + چارت سازمانی ═══════════ */

    public function trainings(Request $r)
    {
        $q = PersonnelTraining::with('personnel');
        if ($r->filled('personnel_id')) $q->where('personnel_id', $r->personnel_id);

        return view('hrpro.trainings', [
            'trainings' => $q->orderByDesc('id')->paginate(25)->withQueryString(),
            'expiring' => PersonnelTraining::expiringSoon(60),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
        ]);
    }

    public function storeTraining(Request $r)
    {
        $data = $r->validate([
            'personnel_id' => 'required|exists:personnel,id',
            'title'        => 'required|string|max:200',
            'institute'    => 'nullable|string|max:200',
            'cert_no'      => 'nullable|string|max:60',
            'issue_jdate'  => 'nullable|string|max:12',
            'expire_jdate' => 'nullable|string|max:12',
            'file'         => 'nullable|file|max:8192|mimes:pdf,jpg,jpeg,png',
        ], [], ['title' => 'عنوان دوره']);
        $data['issue_jdate'] = PersianFileConverter::toJdate($data['issue_jdate'] ?? '');
        $data['expire_jdate'] = PersianFileConverter::toJdate($data['expire_jdate'] ?? '');
        if ($r->hasFile('file')) $data['file_path'] = $r->file('file')->store('trainings', 'public');
        unset($data['file']);
        PersonnelTraining::create($data);
        return back()->with('ok', 'دوره/گواهینامه ثبت شد.');
    }

    public function destroyTraining(PersonnelTraining $training)
    {
        $training->delete();
        return back()->with('ok', 'دوره حذف شد.');
    }

    /** چارت سازمانی تعاملی: واحدها → سِمت‌ها → پرسنل */
    public function orgChart()
    {
        $departments = \App\Models\Department::with(['jobTitles'])->get();
        $people = Personnel::with(['department', 'jobTitle'])->where('status', 'active')
            ->orderByRaw('CAST(code AS INTEGER) ASC')->get();

        return view('hrpro.orgchart', [
            'departments' => $departments,
            'byDept' => $people->groupBy('department_id'),
            'ceo' => $people->first(fn ($p) => str_contains((string) ($p->jobTitle->name ?? ''), 'مدیرعامل')),
            'allPeople' => $people, // 🌳 (v5.54) برای انتخاب سرپرست مستقیم
        ]);
    }

    /** 🌳 (v5.54) تعیین/تغییر سرپرست مستقیم از چارت — زنجیره تایید مراحلِ
     * «سرپرست چارت» همان لحظه به سرپرست جدید وصل می‌شود (بدون دست‌زدن به گردش‌ها) */
    public function setSupervisor(\Illuminate\Http\Request $r, Personnel $person)
    {
        $r->validate(['supervisor_id' => 'nullable|exists:personnel,id']);
        if ((int) $r->supervisor_id === $person->id) {
            return back()->with('err', 'شخص نمی‌تواند سرپرست خودش باشد.');
        }
        // گارد حلقه: سرپرستِ انتخابی نباید خودش زیرمجموعه (مستقیم/غیرمستقیم) این فرد باشد
        $cursor = $r->supervisor_id ? Personnel::find($r->supervisor_id) : null;
        $depth = 0;
        while ($cursor && $depth++ < 20) {
            if ((int) $cursor->supervisor_id === $person->id) {
                return back()->with('err', "⛔ حلقه در چارت: {$cursor->full_name} زیرمجموعه {$person->full_name} است و نمی‌تواند سرپرست او شود.");
            }
            $cursor = $cursor->supervisor_id ? Personnel::find($cursor->supervisor_id) : null;
        }
        $original = $person->getOriginal();
        $person->update(['supervisor_id' => $r->supervisor_id ?: null]);
        \App\Services\AuditLogger::updated($person, $original);
        $supName = $r->supervisor_id ? Personnel::find($r->supervisor_id)->full_name : '—';
        return back()->with('ok', "سرپرست مستقیم «{$person->full_name}» به «{$supName}» تغییر کرد — زنجیره تایید مراحل «سرپرست چارت» او از این پس به همین شخص می‌رسد.");
    }
}
