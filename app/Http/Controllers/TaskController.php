<?php

namespace App\Http\Controllers;

use App\Models\Personnel;
use App\Models\Task;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

class TaskController extends Controller
{
    /* ═══ امنیت v5.7 ═══
     * tasks.* (مدیر/سرپرست/HR): دید و مدیریت همه تسک‌ها
     * tasks.own (پرسنل عادی): فقط تسک‌هایی که به او محول شده یا خودش ساخته */

    /** آیا کاربر جاری مدیر تسک‌هاست؟ */
    private function isTaskManager(): bool
    {
        $u = auth()->user();
        return $u && ($u->hasPermission('tasks.manage') || $u->hasPermission('tasks.*') || $u->hasPermission('*'));
    }

    /** پرسنل متصل به کاربر جاری */
    private function myPersonnelId(): ?int
    {
        return auth()->user()?->personnel_id;
    }

    /** دسترسی به یک تسک: مدیر یا مسئول انجام یا سازنده */
    private function authorizeTask(Task $task): void
    {
        if ($this->isTaskManager()) return;
        $pid = $this->myPersonnelId();
        abort_unless($pid && ($task->assigned_to === $pid || $task->assigned_by === $pid), 403,
            'شما فقط به تسک‌های خودتان دسترسی دارید.');
    }

    public function index(Request $r)
    {
        $q = Task::with(['assignee', 'assigner']);
        // پرسنل عادی (tasks.own): فقط تسک‌های محول به خودش یا ساخته خودش
        if (!$this->isTaskManager()) {
            $pid = $this->myPersonnelId();
            abort_unless($pid, 403, 'حساب شما به پرونده پرسنلی متصل نیست.');
            $q->where(fn ($w) => $w->where('assigned_to', $pid)->orWhere('assigned_by', $pid));
        }
        if ($r->filled('status')) $q->where('status', $r->status);
        if ($r->filled('assigned_to')) $q->where('assigned_to', $r->assigned_to);
        if ($r->filled('priority')) $q->where('priority', $r->priority);
        if ($r->filled('search')) $q->where('title', 'like', '%' . $r->search . '%');

        return view('tasks.index', [
            'tasks' => $q->orderByRaw("CASE status WHEN 'in_progress' THEN 0 WHEN 'todo' THEN 1 WHEN 'waiting' THEN 2 ELSE 3 END")
                ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
                ->orderBy('due_date')->paginate(25)->withQueryString(),
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
            'stats' => [
                'open' => Task::whereIn('status', ['todo', 'in_progress', 'waiting'])->count(),
                'overdue' => Task::whereIn('status', ['todo', 'in_progress', 'waiting'])
                    ->whereNotNull('due_date')->where('due_date', '<', now()->toDateString())->count(),
                'done' => Task::where('status', 'done')->count(),
            ],
        ]);
    }

    public function store(Request $r)
    {
        // پرسنل عادی فقط می‌تواند برای «خودش» تسک بسازد
        if (!$this->isTaskManager()) {
            abort_unless((int) $r->input('assigned_to') === (int) $this->myPersonnelId(), 403,
                'فقط مدیر می‌تواند کار به دیگران محول کند.');
        }
        $r->validate([
            'title' => 'required|string|max:250',
            'assigned_to' => 'required|exists:personnel,id',
            'priority' => 'required|in:low,normal,high,urgent',
            'repeat_interval' => 'nullable|in:daily,weekly,monthly',
        ]);
        $due = $this->jToC($r->due_jdate);
        $task = Task::create([
            'title' => $r->title, 'description' => $r->description,
            // (v5.51) محول‌کننده پیش‌فرض = کاربر لاگین‌شده — رد پای ممیزی همیشه کامل
            'assigned_to' => $r->assigned_to, 'assigned_by' => $r->assigned_by ?: $this->myPersonnelId(),
            'priority' => $r->priority, 'status' => 'todo',
            'repeat_interval' => $r->repeat_interval ?: null,
            'due_date' => $due?->toDateString(),
            'due_jdate' => $due ? Jalalian::fromCarbon($due)->format('Y/m/d') : null,
        ]);

        // چک‌لیست زیرکارها (هر خط یک آیتم)
        foreach (array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $r->input('checklist', '')))) as $i => $line) {
            \App\Models\TaskChecklistItem::create(['task_id' => $task->id, 'title' => $line, 'sort' => $i]);
        }
        $task->updates()->create([
            'personnel_id' => $r->assigned_by ?: null, 'kind' => 'status_change',
            'body' => 'کار ایجاد و تخصیص داده شد.', 'new_status' => 'todo',
        ]);

        // اطلاع‌رسانی به مسئول انجام
        if ($r->boolean('notify')) {
            $p = Personnel::find($r->assigned_to);
            $msg = "همکار گرامی {$p->full_name}\nکار جدید به شما محول شد: «{$task->title}»"
                 . ($task->due_jdate ? "\nمهلت انجام: {$task->due_jdate}" : '') . "\nشرکت فن آوران دریا";
            NotificationService::send($r->input('channels', ['kavenegar']), $msg,
                NotificationService::recipientFromPersonnel($p), auth()->id());
        }
        return back()->with('ok', 'کار ثبت و تخصیص داده شد.');
    }

    public function show(Task $task)
    {
        $this->authorizeTask($task);
        $task->load(['assignee', 'assigner', 'updates.personnel', 'checklist']);
        return view('tasks.show', [
            'task' => $task,
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
        ]);
    }

    /** ثبت گزارش پیشرفت / تغییر وضعیت توسط مسئول یا مدیر */
    public function addUpdate(Request $r, Task $task)
    {
        $this->authorizeTask($task);
        $r->validate(['body' => 'nullable|string|max:2000', 'new_status' => 'nullable|in:todo,in_progress,waiting,done,canceled']);
        if (!$r->filled('body') && !$r->filled('new_status')) {
            return back()->withErrors(['body' => 'گزارش یا تغییر وضعیت الزامی است.']);
        }

        $old = $task->status;
        if ($r->filled('new_status') && $r->new_status !== $old) {
            $task->update([
                'status' => $r->new_status,
                'completed_at' => $r->new_status === 'done' ? now() : null,
            ]);
            // تسک تکرارشونده: با انجام شدن، نسخه دوره بعد خودکار ساخته می‌شود
            if ($r->new_status === 'done' && $task->repeat_interval) {
                $this->spawnRecurring($task);
            }
        }
        $task->updates()->create([
            'personnel_id' => $r->personnel_id ?: null,
            'kind' => $r->filled('new_status') && $r->new_status !== $old ? 'status_change' : 'progress',
            'body' => $r->body,
            'old_status' => $r->filled('new_status') && $r->new_status !== $old ? $old : null,
            'new_status' => $r->filled('new_status') && $r->new_status !== $old ? $r->new_status : null,
        ]);
        return back()->with('ok', 'به‌روزرسانی ثبت شد.');
    }

    /** ارسال یادآوری پیگیری از طرف مدیر — با ثبت در تاریخچه تسک */
    public function remind(Request $r, Task $task)
    {
        abort_unless($this->isTaskManager(), 403, 'فقط مدیر می‌تواند یادآوری ارسال کند.');
        $r->validate(['channels' => 'required|array|min:1']);
        $p = $task->assignee;
        $msg = $r->input('message') ?:
            "همکار گرامی {$p->full_name}\nیادآوری پیگیری کار: «{$task->title}»\nلطفاً وضعیت را در سامانه به‌روزرسانی و نتیجه دقیق را اعلام کنید.\nشرکت فن آوران دریا";

        NotificationService::send($r->channels, $msg, NotificationService::recipientFromPersonnel($p), auth()->id());
        $task->updates()->create([
            'kind' => 'reminder',
            'body' => 'یادآوری از طریق ' . implode('، ', array_map(fn($c) => \App\Models\NotificationLog::channelLabel($c), $r->channels)) . ' ارسال شد.',
        ]);
        return back()->with('ok', 'پیام یادآوری ارسال و در تاریخچه کار ثبت شد.');
    }

    public function update(Request $r, Task $task)
    {
        abort_unless($this->isTaskManager() || $task->assigned_by === $this->myPersonnelId(), 403,
            'فقط مدیر یا سازنده تسک می‌تواند آن را ویرایش کند.');
        $r->validate(['title' => 'required|string|max:250', 'priority' => 'required|in:low,normal,high,urgent']);
        $due = $this->jToC($r->due_jdate);
        $task->update([
            'title' => $r->title, 'description' => $r->description,
            'assigned_to' => $r->assigned_to ?: $task->assigned_to,
            'priority' => $r->priority,
            'due_date' => $due?->toDateString() ?? $task->due_date,
            'due_jdate' => $due ? Jalalian::fromCarbon($due)->format('Y/m/d') : $task->due_jdate,
        ]);
        return back()->with('ok', 'کار ویرایش شد.');
    }

    public function destroy(Task $task)
    {
        abort_unless($this->isTaskManager() || $task->assigned_by === $this->myPersonnelId(), 403,
            'فقط مدیر یا سازنده تسک می‌تواند آن را حذف کند.');
        $task->delete();
        return redirect()->route('tasks.index')->with('ok', 'کار حذف شد.');
    }

    /** نمای کانبان: ستون‌های todo / in_progress / waiting / done */
    public function kanban(Request $r)
    {
        $q = Task::with(['assignee', 'checklist']);
        if (!$this->isTaskManager()) {
            $pid = $this->myPersonnelId();
            abort_unless($pid, 403);
            $q->where(fn ($w) => $w->where('assigned_to', $pid)->orWhere('assigned_by', $pid));
        }
        if ($r->filled('assigned_to')) $q->where('assigned_to', $r->assigned_to);
        $tasks = $q->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
            ->orderBy('due_date')->take(300)->get();

        return view('tasks.kanban', [
            'cols' => [
                'todo'        => ['label' => '📋 برای انجام',  'tasks' => $tasks->where('status', 'todo')->values()],
                'in_progress' => ['label' => '⚙️ در حال انجام', 'tasks' => $tasks->where('status', 'in_progress')->values()],
                'waiting'     => ['label' => '⏸ در انتظار',    'tasks' => $tasks->where('status', 'waiting')->values()],
                'done'        => ['label' => '✅ انجام شده',    'tasks' => $tasks->where('status', 'done')->take(30)->values()],
            ],
            'personnel' => Personnel::where('status', 'active')->orderByRaw('CAST(code AS INTEGER) ASC')->get(),
        ]);
    }

    /** تیک زدن/برداشتن آیتم چک‌لیست */
    public function toggleChecklist(\App\Models\TaskChecklistItem $item)
    {
        $this->authorizeTask($item->task);
        $item->update(['is_done' => !$item->is_done]);
        return back();
    }

    /** افزودن آیتم چک‌لیست به تسک موجود */
    public function addChecklistItem(Request $r, Task $task)
    {
        $this->authorizeTask($task);
        $r->validate(['title' => 'required|string|max:300']);
        \App\Models\TaskChecklistItem::create([
            'task_id' => $task->id, 'title' => $r->title,
            'sort' => (int) $task->checklist()->max('sort') + 1,
        ]);
        return back()->with('ok', 'آیتم چک‌لیست اضافه شد.');
    }

    public function destroyChecklistItem(\App\Models\TaskChecklistItem $item)
    {
        $this->authorizeTask($item->task);
        $item->delete();
        return back();
    }

    /** ساخت خودکار نسخه بعدی تسک تکرارشونده */
    private function spawnRecurring(Task $task): void
    {
        $nextDue = null;
        if ($task->due_date) {
            $base = \Illuminate\Support\Carbon::parse($task->due_date);
            $nextDue = match ($task->repeat_interval) {
                'daily'   => $base->addDay(),
                'weekly'  => $base->addWeek(),
                'monthly' => $base->addMonth(),
                default   => null,
            };
        }
        $new = Task::create([
            'title' => $task->title, 'description' => $task->description,
            'assigned_to' => $task->assigned_to, 'assigned_by' => $task->assigned_by,
            'priority' => $task->priority, 'status' => 'todo',
            'repeat_interval' => $task->repeat_interval,
            'due_date' => $nextDue?->toDateString(),
            'due_jdate' => $nextDue ? Jalalian::fromCarbon($nextDue)->format('Y/m/d') : null,
        ]);
        // کپی چک‌لیست (همه تیک‌نخورده)
        foreach ($task->checklist as $item) {
            \App\Models\TaskChecklistItem::create(['task_id' => $new->id, 'title' => $item->title, 'sort' => $item->sort]);
        }
        $new->updates()->create(['kind' => 'status_change', 'body' => "ایجاد خودکار (تکرار {$task->repeatLabel()}) پس از انجام {$task->id}", 'new_status' => 'todo']);
    }

    private function jToC(?string $j)
    {
        if (!$j) return null;
        $j = str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($j));
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
        try { return (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon(); } catch (\Throwable) { return null; }
    }
}
