<?php

namespace App\Http\Controllers;

use App\Models\Pointage;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;

class PointageController extends Controller
{
    public function index(Request $request)
    {
        $selectedDate = $request->query('date', now('Europe/Paris')->toDateString());
        try {
            $selected = Carbon::createFromFormat('!Y-m-d', $selectedDate, 'Europe/Paris');
            if ($selected->format('Y-m-d') !== $selectedDate) {
                throw new \InvalidArgumentException('Date invalide');
            }
        } catch (\Throwable $e) {
            $selected = now('Europe/Paris')->startOfDay();
            $selectedDate = $selected->toDateString();
        }

        $pointage = $this->findDay($selectedDate);
        [$weekStart, $weekEnd] = [
            $selected->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
            $selected->copy()->endOfWeek(Carbon::SUNDAY)->toDateString(),
        ];
        $week = Pointage::where('user_id', Auth::id())
            ->whereBetween('work_date', [$weekStart, $weekEnd])->get();

        $workedMinutes = $week->sum(fn($p) => $this->workedMinutes($p));
        $balanceMinutes = $workedMinutes - 2100;

        // Balance mensuelle cumulée jusqu'au jour sélectionné.
        $monthStart = $selected->copy()->startOfMonth();
        $monthDays = Pointage::where('user_id', Auth::id())
            ->whereBetween('work_date', [$monthStart->toDateString(), $selectedDate])
            ->get();
        $monthWorkedMinutes = $monthDays->sum(fn($p) => $this->workedMinutes($p));
        $monthTargetMinutes = $this->weekdaysInRange($monthStart, $selected) * 420;
        $monthBalanceMinutes = $monthWorkedMinutes - $monthTargetMinutes;

        $history = Pointage::where('user_id', Auth::id())
            ->orderByDesc('work_date')->limit(8)->get();

        $previousDate = $selected->copy()->subDay()->toDateString();
        $nextDate = $selected->copy()->addDay()->toDateString();
        $selectedLabel = $selected->locale('fr')->translatedFormat('l d F');

        return view('pointage.index', compact(
            'pointage', 'workedMinutes', 'balanceMinutes', 'history',
            'monthWorkedMinutes', 'monthTargetMinutes', 'monthBalanceMinutes',
            'selectedDate', 'selectedLabel', 'previousDate', 'nextDate'
        ));
    }

    public function history(Request $request)
    {
        $monthInput = $request->query('month', now('Europe/Paris')->format('Y-m'));
        try {
            $month = Carbon::createFromFormat('!Y-m', $monthInput, 'Europe/Paris');
        } catch (\Throwable $e) {
            $month = now('Europe/Paris')->startOfMonth();
        }

        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();
        $days = Pointage::where('user_id', Auth::id())
            ->whereBetween('work_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('work_date')->get()->keyBy(fn($p) => $p->work_date->format('Y-m-d'));

        $calendarStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);
        $calendar = [];
        for ($date = $calendarStart->copy(); $date->lte($calendarEnd); $date->addDay()) {
            $key = $date->toDateString();
            $p = $days->get($key);
            $calendar[] = [
                'date' => $date->copy(),
                'inMonth' => $date->month === $month->month,
                'pointage' => $p,
                'minutes' => $p ? $this->workedMinutes($p) : null,
            ];
        }

        $monthWorkedMinutes = $days->sum(fn($p) => $this->workedMinutes($p));
        $monthBalanceMinutes = $monthWorkedMinutes - ($this->weekdaysInRange($monthStart, $monthEnd) * 420);

        return view('pointage.history', compact('month', 'calendar', 'monthWorkedMinutes', 'monthBalanceMinutes'));
    }

    public function summary()
    {
        [$weekStart, $weekEnd] = $this->currentWeekRange();
        $week = Pointage::where('user_id', Auth::id())
            ->whereBetween('work_date', [$weekStart, $weekEnd])->get();
        $workedMinutes = $week->sum(fn($p) => $this->workedMinutes($p));
        $balanceMinutes = $workedMinutes - 2100;

        $monthStart = now('Europe/Paris')->startOfMonth();
        $monthEnd = now('Europe/Paris')->endOfMonth();
        $month = Pointage::where('user_id', Auth::id())
            ->whereBetween('work_date', [$monthStart->toDateString(), $monthEnd->toDateString()])->get();
        $monthWorkedMinutes = $month->sum(fn($p) => $this->workedMinutes($p));
        $monthBalanceMinutes = $monthWorkedMinutes - ($this->weekdaysInRange($monthStart, $monthEnd) * 420);

        return view('pointage.summary', compact('workedMinutes', 'balanceMinutes', 'monthWorkedMinutes', 'monthBalanceMinutes'));
    }

    public function saveDay(Request $request)
    {
        $data = $request->validate([
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'pause_minutes' => 'required|integer|in:0,15,30,45,60,75,90,120',
            'note' => 'nullable|string|max:2000',
            'work_date' => 'required|date_format:Y-m-d',
        ]);

        $p = $this->getOrCreateDate($data['work_date']);
        $date = $p->work_date->format('Y-m-d');
        $start = Carbon::createFromFormat('Y-m-d H:i', $date . ' ' . $data['start_time'], 'Europe/Paris');
        $end = !empty($data['end_time'])
            ? Carbon::createFromFormat('Y-m-d H:i', $date . ' ' . $data['end_time'], 'Europe/Paris')
            : null;

        if ($end && $end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages(['end_time' => 'La fin de poste doit être après la prise de poste.']);
        }

        $p->started_at = $start;
        $p->ended_at = $end;
        $p->planned_end_time = $data['end_time'] ? $data['end_time'] . ':00' : '16:00:00';
        $p->pause_minutes = (int) $data['pause_minutes'];
        $p->note = $data['note'] ?? null;
        $p->save();

        return redirect()->route('pointage.index', ['date' => $date])->with('success', 'Pointage de la journée enregistré.');
    }

    public function action(Request $request)
    {
        $data = $request->validate([
            'action' => 'required|in:start,end',
            'time' => 'required|date_format:H:i',
        ]);
        $p = $this->getOrCreateToday();
        $field = $data['action'] === 'start' ? 'started_at' : 'ended_at';

        if ($data['action'] === 'end' && !$p->started_at) {
            throw ValidationException::withMessages(['action' => 'Enregistre d’abord ta prise de poste.']);
        }

        $timestamp = Carbon::createFromFormat('Y-m-d H:i', $p->work_date->format('Y-m-d') . ' ' . $data['time'], 'Europe/Paris');
        if ($data['action'] === 'end' && $p->started_at && $timestamp->lessThanOrEqualTo($p->started_at)) {
            throw ValidationException::withMessages(['time' => 'La fin de poste doit être après la prise de poste.']);
        }

        $p->{$field} = $timestamp;
        $p->save();

        return redirect()->route('pointage.index')->with('success', 'Horaire enregistré.');
    }

    public function adjust(Request $request)
    {
        $data = $request->validate([
            'minutes' => 'nullable|integer|in:-60,-30,30,60',
            'custom_time' => 'nullable|date_format:H:i',
        ]);
        if (!isset($data['minutes']) && empty($data['custom_time'])) {
            throw ValidationException::withMessages(['custom_time' => 'Choisis un ajustement ou une heure personnalisée.']);
        }

        $p = $this->getOrCreateToday();
        if (!empty($data['custom_time'])) {
            $p->planned_end_time = $data['custom_time'] . ':00';
        } else {
            $base = Carbon::createFromFormat('H:i:s', $p->planned_end_time ?: '16:00:00');
            $p->planned_end_time = $base->addMinutes((int) $data['minutes'])->format('H:i:s');
        }
        $p->save();

        return back()->with('success', 'Heure prévue mise à jour.');
    }

    public function pause(Request $request)
    {
        $data = $request->validate([
            'pause_minutes' => 'required|integer|in:0,15,30,45,60,75,90,120',
        ]);

        $p = $this->getOrCreateToday();
        $p->pause_minutes = (int) $data['pause_minutes'];
        $p->save();

        return back()->with('success', 'Durée de pause enregistrée.');
    }

    public function note(Request $request)
    {
        $data = $request->validate(['note' => 'nullable|string|max:2000']);
        $p = $this->getOrCreateToday();
        $p->note = $data['note'] ?? null;
        $p->save();

        return back()->with('success', 'Note enregistrée.');
    }

    private function getOrCreateDate(string $date): Pointage
    {
        if ($existing = $this->findDay($date)) return $existing;

        try {
            return Pointage::create([
                'user_id' => Auth::id(),
                'work_date' => $date,
                'planned_end_time' => '16:00:00',
                'pause_minutes' => 60,
            ]);
        } catch (QueryException $e) {
            if ($existing = $this->findDay($date)) return $existing;
            throw $e;
        }
    }

    private function getOrCreateToday(): Pointage
    {
        $date = now('Europe/Paris')->toDateString();
        if ($existing = $this->findDay($date)) return $existing;

        try {
            return Pointage::create([
                'user_id' => Auth::id(),
                'work_date' => $date,
                'planned_end_time' => '16:00:00',
            ]);
        } catch (QueryException $e) {
            if ($existing = $this->findDay($date)) return $existing;
            throw $e;
        }
    }

    private function findDay(string $date): ?Pointage
    {
        return Pointage::where('user_id', Auth::id())->whereDate('work_date', $date)->first();
    }

    private function workedMinutes(Pointage $p): int
    {
        if (!$p->started_at || !$p->ended_at) return 0;
        return max(0, $p->started_at->diffInMinutes($p->ended_at) - (int) ($p->pause_minutes ?? 60));
    }

    private function currentWeekRange(): array
    {
        return [
            now('Europe/Paris')->startOfWeek(Carbon::MONDAY)->toDateString(),
            now('Europe/Paris')->endOfWeek(Carbon::SUNDAY)->toDateString(),
        ];
    }

    private function weekdaysInRange(Carbon $start, Carbon $end): int
    {
        $count = 0;
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) if ($d->isWeekday()) $count++;
        return $count;
    }
}
