<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * 🔍 جستجوی سراسری — یک کادر، جستجو در همه بخش‌ها:
 * پرسنل، مشتریان، تامین‌کنندگان، فاکتورها، نامه‌های رسمی، کارتابل داخلی،
 * تسک‌ها، کالاهای انبار، دستگاه‌ها، صورتجلسه‌های حمل، قبض باسکول، صیادان.
 * هر گروه فقط برای دارندگان مجوز همان بخش نمایش داده می‌شود.
 */
class GlobalSearchController extends Controller
{
    public function search(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $u = auth()->user();
        $groups = [];

        if (mb_strlen($q) >= 2 && $u) {
            $like = "%$q%";

            /* پرسنل */
            if ($u->hasPermission('personnel.view')) {
                $rows = \App\Models\Personnel::where(fn ($w) => $w->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)->orWhere('code', 'like', $like)
                        ->orWhere('national_code', 'like', $like)->orWhere('phone', 'like', $like))
                    ->take(8)->get();
                if ($rows->count()) $groups['👤 پرسنل'] = $rows->map(fn ($p) => [
                    'title' => "{$p->code} — {$p->full_name}",
                    'sub'   => $p->jobTitle->name ?? '',
                    'url'   => route('personnel.show', $p),
                ]);
            }

            /* مشتریان (v5.28: تفکیک فروش/خرید) */
            if ($u->hasPermission('sales.view')) {
                $rows = \App\Models\Customer::where(fn ($w) => $w->where('name', 'like', $like)
                        ->orWhere('company_name', 'like', $like)->orWhere('mobile', 'like', $like))->take(8)->get();
                if ($rows->count()) $groups['🛒 مشتریان'] = $rows->map(fn ($c) => [
                    'title' => $c->name, 'sub' => $c->city ?: '', 'url' => route('customers.show', $c),
                ]);
            }

            /* تامین‌کنندگان */
            if ($u->hasPermission('purchasing.view')) {
                $rows = \App\Models\Supplier::where(fn ($w) => $w->where('name', 'like', $like)
                        ->orWhere('mobile', 'like', $like))->take(6)->get();
                if ($rows->count()) $groups['📦 تامین‌کنندگان'] = $rows->map(fn ($s) => [
                    'title' => $s->name, 'sub' => $s->city ?? '', 'url' => route('suppliers.show', $s),
                ]);
            }

            /* فاکتورها */
            if ($u->hasPermission('invoices.view')) {
                $rows = \App\Models\Invoice::where(fn ($w) => $w->where('invoice_no', 'like', $like)
                        ->orWhere('buyer_name', 'like', $like))->take(8)->get();
                if ($rows->count()) $groups['🧾 فاکتورها'] = $rows->map(fn ($i) => [
                    'title' => "{$i->invoice_no} — " . ($i->buyer_name ?: 'مصرف‌کننده'),
                    'sub'   => \App\Services\Money::rial($i->grand_total) . ' ریال — ' . $i->jdate,
                    'url'   => route('invoices.show', $i),
                ]);
            }

            /* نامه‌های رسمی */
            if ($u->hasPermission('letters.view')) {
                $rows = \App\Models\Letter::where(fn ($w) => $w->where('subject', 'like', $like)
                        ->orWhere('letter_no', 'like', $like)->orWhere('recipient', 'like', $like)
                        ->orWhere('incoming_no', 'like', $like))->take(8)->get();
                if ($rows->count()) $groups['✉️ نامه‌های رسمی'] = $rows->map(fn ($l) => [
                    'title' => ($l->direction === 'in' ? ($l->incoming_no ?: $l->letter_no) : $l->letter_no) . " — {$l->subject}",
                    'sub'   => ($l->direction === 'in' ? 'وارده از: ' : 'گیرنده: ') . $l->recipient,
                    'url'   => route('letters.show', $l),
                ]);
            }

            /* کارتابل داخلی (فقط نامه‌های مربوط به من؛ مدیر همه) */
            if ($u->hasPermission('correspondence.own')) {
                $me = $u->personnel_id;
                $isMgr = $u->hasPermission('letters.manage') || $u->hasPermission('personnel.manage');
                $rows = \App\Models\InternalLetter::where('is_draft', false)
                    ->where(fn ($w) => $w->where('subject', 'like', $like)->orWhere('indicator_no', 'like', $like))
                    ->when(!$isMgr, fn ($qq) => $qq->where(fn ($w) => $w->where('from_personnel_id', $me)
                        ->orWhereHas('recipients', fn ($rr) => $rr->where('personnel_id', $me))))
                    ->take(8)->get();
                if ($rows->count()) $groups['📥 کارتابل داخلی'] = $rows->map(fn ($l) => [
                    'title' => "{$l->indicator_no} — {$l->subject}",
                    'sub'   => 'از: ' . ($l->sender->full_name ?? ''),
                    'url'   => route('correspondence.show', $l),
                ]);
            }

            /* تسک‌ها */
            if ($u->hasPermission('tasks.own')) {
                $me = $u->personnel_id;
                $isMgr = $u->hasPermission('tasks.manage') || $u->hasPermission('personnel.manage');
                $rows = \App\Models\Task::where('title', 'like', $like)
                    ->when(!$isMgr, fn ($qq) => $qq->where(fn ($w) => $w->where('assigned_to', $me)->orWhere('assigned_by', $me)))
                    ->take(8)->get();
                if ($rows->count()) $groups['✅ تسک‌ها'] = $rows->map(fn ($t) => [
                    'title' => $t->title,
                    'sub'   => 'مسئول: ' . ($t->assignee->full_name ?? '') . ($t->due_jdate ? " — مهلت {$t->due_jdate}" : ''),
                    'url'   => route('tasks.show', $t),
                ]);
            }

            /* انبار */
            if ($u->hasPermission('warehouse.view')) {
                $rows = \App\Models\WarehouseItem::where(fn ($w) => $w->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like))->take(8)->get();
                if ($rows->count()) $groups['📦 کالاهای انبار'] = $rows->map(fn ($i) => [
                    'title' => "{$i->code} — {$i->name}",
                    'sub'   => 'موجودی: ' . ($i->stock + 0) . ' ' . $i->unit,
                    'url'   => route('warehouse.show', $i),
                ]);
            }

            /* دستگاه‌ها */
            if ($u->hasPermission('machines.view')) {
                $rows = \App\Models\Machine::where('name', 'like', $like)->take(6)->get();
                if ($rows->count()) $groups['⚙️ دستگاه‌ها'] = $rows->map(fn ($m) => [
                    'title' => $m->name, 'sub' => $m->location ?: '', 'url' => route('machines.show', $m),
                ]);
            }

            /* صورتجلسه حمل */
            if ($u->hasPermission('sales.view')) {
                $rows = \App\Models\ShipmentReport::withoutGlobalScope('company')
                    ->where(fn ($w) => $w->where('number', 'like', $like)->orWhere('product_name', 'like', $like)
                        ->orWhere('receiver_name', 'like', $like))->take(6)->get();
                if ($rows->count()) $groups['🚚 صورتجلسه حمل'] = $rows->map(fn ($s) => [
                    'title' => "{$s->number} — " . ($s->product_name ?: ''),
                    'sub'   => 'گیرنده: ' . ($s->receiver_name ?: '—'),
                    'url'   => route('shipments.show', $s),
                ]);
            }

            /* باسکول */
            if ($u->hasPermission('weighbridge.view')) {
                $rows = \App\Models\WeighbridgeRecord::where(fn ($w) => $w->where('ticket_no', 'like', $like)
                        ->orWhere('truck_no', 'like', $like)->orWhere('driver_name', 'like', $like))->take(6)->get();
                if ($rows->count()) $groups['⚖️ قبض باسکول'] = $rows->map(fn ($w2) => [
                    'title' => "قبض {$w2->ticket_no} — {$w2->product_name}",
                    'sub'   => "{$w2->jdate} — " . number_format((float) $w2->net_weight) . ' kg',
                    'url'   => route('weighbridge.index', ['search' => $w2->ticket_no]),
                ]);
            }

            /* صیادان */
            if ($u->hasPermission('fisherfinance.view')) {
                $rows = \App\Models\Fisherman::where(fn ($w) => $w->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like)->orWhere('phone', 'like', $like))->take(6)->get();
                if ($rows->count()) $groups['🎣 صیادان'] = $rows->map(fn ($f) => [
                    'title' => "{$f->code} — {$f->name}",
                    'sub'   => $f->phone ?: '',
                    'url'   => route('fisherfinance.annual', ['fisherman_id' => $f->id]),
                ]);
            }
        }

        return view('search', ['q' => $q, 'groups' => $groups]);
    }
}
