<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Holiday;
use App\Models\Payslip;
use App\Models\Personnel;
use Morilog\Jalali\Jalalian;

class DashboardController extends Controller
{
    public function index()
    {
        $now = Jalalian::now();
        $today = now()->toDateString();

        $todayRecords = AttendanceRecord::with('personnel')->whereDate('date', $today)->get();

        $start = (new Jalalian($now->getYear(), $now->getMonth(), 1))->toCarbon();

        /* ═══ ویجت گفتگوی آنلاین: گروه‌های من + پیام‌های خوانده‌نشده + آخرین پیام‌ها ═══ */
        $me = auth()->user()?->personnel_id;
        $chatRooms = collect();
        $recentMessages = collect();
        if ($me) {
            $chatRooms = \App\Models\ChatRoom::whereHas('members', fn ($q) => $q->where('personnel_id', $me))
                ->with(['members'])
                ->get()
                ->map(function ($room) use ($me) {
                    $member = $room->members->firstWhere('personnel_id', $me);
                    $lastRead = $member?->last_read_at;
                    $unread = \App\Models\ChatMessage::where('room_id', $room->id)
                        ->where('sender_id', '!=', $me)->where('is_deleted', false)
                        ->when($lastRead, fn ($q) => $q->where('created_at', '>', $lastRead))
                        ->count();
                    $last = \App\Models\ChatMessage::where('room_id', $room->id)
                        ->where('is_deleted', false)->latest()->with('sender')->first();
                    $room->unread_count = $unread;
                    $room->last_message = $last;
                    return $room;
                })
                ->sortByDesc(fn ($r) => $r->last_message?->created_at ?? $r->created_at)
                ->values();

            $recentMessages = \App\Models\ChatMessage::whereIn('room_id', $chatRooms->pluck('id'))
                ->where('is_deleted', false)->where('sender_id', '!=', $me)
                ->with(['sender', 'room'])->latest()->take(5)->get();
        }

        /* ═══ ویجت کارهای روزانه: تسک‌های امروز/عقب‌افتاده/پیش‌رو + چک‌لیست ═══ */
        $todos = collect();
        $todoStats = ['today' => 0, 'overdue' => 0, 'upcoming' => 0, 'done_today' => 0];
        if ($me) {
            $all = \App\Models\Todo::where('personnel_id', $me)->with('items')->get();
            $todayJ = $now->format('Y/m/d');
            $todos = $all->where('is_done', false)
                ->sortBy([['due_date', 'asc'], ['priority', 'desc']])
                ->take(8)->values();
            $todoStats = [
                'today' => $all->where('is_done', false)->where('due_jdate', $todayJ)->count(),
                'overdue' => $all->where('is_done', false)->filter(fn ($t) => $t->due_date && $t->due_date->isPast() && !$t->due_date->isToday())->count(),
                'upcoming' => $all->where('is_done', false)->filter(fn ($t) => $t->due_date && $t->due_date->isFuture())->count(),
                'done_today' => $all->where('is_done', true)->filter(fn ($t) => $t->done_at && $t->done_at->isToday())->count(),
            ];
        }

        // تسک‌های سازمانی محول‌شده به من (جدا از کارهای شخصی)
        $myTasks = $me
            ? \App\Models\Task::where('assigned_to', $me)->whereNotIn('status', ['done', 'cancelled'])
                ->latest()->take(5)->get()
            : collect();

        return view('dashboard', [
            'now' => $now,
            'chatRooms' => $chatRooms,
            'recentMessages' => $recentMessages,
            'todos' => $todos,
            'todoStats' => $todoStats,
            'myTasks' => $myTasks,
            'stats' => [
                'personnel_total' => Personnel::where('status', 'active')->count(),
                'departments' => Department::count(),
                'present_today' => $todayRecords->where('day_type', 'work')->count(),
                'absent_today' => $todayRecords->where('day_type', 'absence')->count(),
                'on_leave_today' => $todayRecords->whereIn('day_type', ['daily_leave', 'hourly_leave'])->count(),
                'month_worked_hours' => round(AttendanceRecord::where('date', '>=', $start)->sum('worked_minutes') / 60),
                'month_overtime_hours' => round(AttendanceRecord::where('date', '>=', $start)->sum('overtime_minutes') / 60),
                'payslips_this_month' => Payslip::where('year', $now->getYear())->where('month', $now->getMonth())->count(),
                'holidays_this_month' => Holiday::whereBetween('date', [$start, (clone $start)->addDays(30)])->count(),
            ],
            'todayRecords' => $todayRecords->take(10),
            'recentPersonnel' => Personnel::latest()->take(5)->get(),
        ]);
    }
}
