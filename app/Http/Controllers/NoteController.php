<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\Todo;
use App\Models\TodoItem;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;

/**
 * یادداشت‌ها و ToDoList شخصی هر پرسنل
 * - یادداشت‌های رنگی با پین و بایگانی
 * - تسک‌ها با اولویت، دسته، مهلت شمسی، چک‌لیست زیرمجموعه، تکرار
 * - یادآوری زمان‌دار از طریق پیامک/بله/تلگرام/روبیکا (اجرای خودکار در هر بازدید + cron)
 */
class NoteController extends Controller
{
    private function me(Request $r)
    {
        $p = $r->user()?->personnel;
        abort_unless($p, 403, 'حساب شما به پرونده پرسنلی متصل نیست.');
        return $p;
    }

    public function index(Request $r)
    {
        $me = $this->me($r);
        self::runReminders(); // fallback بدون cron

        $todosQ = Todo::with('items')->where('personnel_id', $me->id);
        if ($r->input('filter') === 'done') $todosQ->where('is_done', true);
        elseif ($r->input('filter') === 'today') $todosQ->where('is_done', false)->whereDate('due_date', now());
        elseif ($r->input('filter') === 'overdue') $todosQ->where('is_done', false)->whereNotNull('due_date')->whereDate('due_date', '<', now());
        else $todosQ->where('is_done', false);
        if ($r->filled('category')) $todosQ->where('category', $r->category);

        return view('notes.index', [
            'me' => $me,
            'notes' => Note::where('personnel_id', $me->id)->where('is_archived', $r->boolean('archived'))
                ->orderByDesc('is_pinned')->orderByDesc('updated_at')->get(),
            'todos' => $todosQ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
                ->orderBy('due_date')->orderBy('sort')->get(),
            'stats' => [
                'open' => Todo::where('personnel_id', $me->id)->where('is_done', false)->count(),
                'today' => Todo::where('personnel_id', $me->id)->where('is_done', false)->whereDate('due_date', now())->count(),
                'overdue' => Todo::where('personnel_id', $me->id)->where('is_done', false)->whereNotNull('due_date')->whereDate('due_date', '<', now())->count(),
                'done_week' => Todo::where('personnel_id', $me->id)->where('is_done', true)->where('done_at', '>=', now()->subWeek())->count(),
            ],
            'categories' => Todo::categories(),
        ]);
    }

    /* ---------------- یادداشت‌ها ---------------- */

    public function storeNote(Request $r)
    {
        $me = $this->me($r);
        $r->validate(['title' => 'required|string|max:200']);
        Note::create([
            'personnel_id' => $me->id, 'title' => $r->title, 'body' => $r->body,
            'color' => in_array($r->color, array_keys(Note::colors())) ? $r->color : 'yellow',
        ]);
        return back()->with('ok', 'یادداشت ثبت شد.');
    }

    public function updateNote(Request $r, Note $note)
    {
        abort_unless($note->personnel_id === $this->me($r)->id, 403);
        $note->update($r->only(['title', 'body', 'color']) + [
            'is_pinned' => $r->boolean('is_pinned', $note->is_pinned),
            'is_archived' => $r->boolean('is_archived', $note->is_archived),
        ]);
        return back()->with('ok', 'یادداشت به‌روزرسانی شد.');
    }

    public function togglePin(Request $r, Note $note)
    {
        abort_unless($note->personnel_id === $this->me($r)->id, 403);
        $note->update(['is_pinned' => !$note->is_pinned]);
        return back();
    }

    public function archiveNote(Request $r, Note $note)
    {
        abort_unless($note->personnel_id === $this->me($r)->id, 403);
        $note->update(['is_archived' => !$note->is_archived]);
        return back()->with('ok', $note->is_archived ? 'بایگانی شد.' : 'از بایگانی خارج شد.');
    }

    public function destroyNote(Request $r, Note $note)
    {
        abort_unless($note->personnel_id === $this->me($r)->id, 403);
        $note->delete();
        return back()->with('ok', 'یادداشت حذف شد.');
    }

    /* ---------------- تسک‌ها ---------------- */

    public function storeTodo(Request $r)
    {
        $me = $this->me($r);
        $r->validate(['title' => 'required|string|max:250']);
        $due = $this->jToC($r->due_jdate);
        $remindAt = null;
        if ($r->boolean('remind') && $r->filled('remind_jdate')) {
            $rd = $this->jToC($r->remind_jdate);
            if ($rd) {
                [$h, $m] = array_pad(explode(':', $r->input('remind_time', '08:00')), 2, 0);
                $remindAt = $rd->setTime((int)$h, (int)$m);
            }
        }
        $todo = Todo::create([
            'personnel_id' => $me->id, 'title' => $r->title, 'description' => $r->description,
            'priority' => $r->input('priority', 'normal'), 'category' => $r->category,
            'due_date' => $due?->toDateString(),
            'due_jdate' => $due ? $this->fa2en($r->due_jdate) : null,
            'due_time' => $r->due_time,
            'remind' => $r->boolean('remind'),
            'remind_jdate' => $r->boolean('remind') ? $this->fa2en((string)$r->remind_jdate) : null,
            'remind_time' => $r->boolean('remind') ? $r->input('remind_time', '08:00') : null,
            'remind_at' => $remindAt,
            'remind_channels' => $r->boolean('remind') ? $r->input('remind_channels', ['kavenegar']) : null,
            'repeat' => $r->input('repeat', 'none'),
        ]);
        // چک‌لیست زیرمجموعه (هر خط یک آیتم)
        foreach (array_filter(array_map('trim', explode("\n", (string)$r->checklist))) as $i => $line) {
            $todo->items()->create(['title' => $line, 'sort' => $i]);
        }
        return back()->with('ok', 'کار ثبت شد' . ($remindAt ? ' — یادآوری: ' . $todo->remind_jdate . ' ' . $todo->remind_time : '') . '.');
    }

    public function toggleTodo(Request $r, Todo $todo)
    {
        abort_unless($todo->personnel_id === $this->me($r)->id, 403);
        $done = !$todo->is_done;
        $todo->update(['is_done' => $done, 'done_at' => $done ? now() : null]);

        // تکرارشونده: با انجام، نسخه بعدی ساخته می‌شود
        if ($done && $todo->repeat !== 'none' && $todo->due_date) {
            $next = match ($todo->repeat) {
                'daily' => $todo->due_date->copy()->addDay(),
                'weekly' => $todo->due_date->copy()->addWeek(),
                'monthly' => $todo->due_date->copy()->addMonth(),
            };
            $new = $todo->replicate(['is_done', 'done_at', 'reminded_at']);
            $new->due_date = $next;
            $new->due_jdate = Jalalian::fromDateTime($next)->format('Y/m/d');
            if ($todo->remind_at) $new->remind_at = $todo->remind_at->copy()->addDays($todo->due_date->diffInDays($next));
            $new->save();
            foreach ($todo->items as $it) $new->items()->create(['title' => $it->title, 'sort' => $it->sort]);
        }
        return back();
    }

    public function toggleItem(Request $r, TodoItem $item)
    {
        abort_unless($item->todo->personnel_id === $this->me($r)->id, 403);
        $item->update(['is_done' => !$item->is_done]);
        return back();
    }

    public function destroyTodo(Request $r, Todo $todo)
    {
        abort_unless($todo->personnel_id === $this->me($r)->id, 403);
        $todo->delete();
        return back()->with('ok', 'کار حذف شد.');
    }

    /* ---------------- موتور یادآوری ---------------- */

    public static function runReminders(): int
    {
        $sent = 0;
        $due = Todo::with('personnel')->where('remind', true)->where('is_done', false)
            ->whereNull('reminded_at')->whereNotNull('remind_at')
            ->where('remind_at', '<=', now())->limit(20)->get();
        foreach ($due as $todo) {
            if (!$todo->personnel) continue;
            $msg = "⏰ یادآوری کار\n«{$todo->title}»"
                . ($todo->due_jdate ? "\nمهلت: {$todo->due_jdate}" . ($todo->due_time ? ' ساعت ' . $todo->due_time : '') : '')
                . ($todo->description ? "\n" . mb_substr($todo->description, 0, 100) : '')
                . "\nسامانه CRM فن آوران دریا";
            NotificationService::send($todo->remind_channels ?: ['kavenegar'], $msg,
                NotificationService::recipientFromPersonnel($todo->personnel));
            $todo->update(['reminded_at' => now()]);
            $sent++;
        }
        return $sent;
    }

    private function jToC(?string $j): ?\Carbon\Carbon
    {
        $j = $this->fa2en($j ?? '');
        if (!preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', $j, $m)) return null;
        try { return (new Jalalian((int)$m[1], (int)$m[2], (int)$m[3]))->toCarbon(); } catch (\Throwable) { return null; }
    }

    private function fa2en(string $s): string
    {
        return str_replace(['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], ['0','1','2','3','4','5','6','7','8','9'], trim($s));
    }
}
