<?php

namespace App\Http\Controllers;

use App\Models\Pointage;
use App\Support\FrenchWorkCalendar;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PointageController extends Controller
{
    private const TZ = 'Europe/Paris';

    public function index(Request $request)
    {
        $selectedDate = $request->query('date', now(self::TZ)->toDateString());
        try {
            $selected = Carbon::createFromFormat('!Y-m-d', $selectedDate, self::TZ);
            if ($selected->format('Y-m-d') !== $selectedDate) throw new \InvalidArgumentException('Date invalide');
        } catch (\Throwable $e) {
            $selected = now(self::TZ)->startOfDay();
            $selectedDate = $selected->toDateString();
        }

        $pointage = $this->findDay($selectedDate);
        $weekStart = $selected->copy()->startOfWeek(Carbon::MONDAY);
        $weekEndToDate = $selected->copy()->endOfDay();
        $weekRows = Pointage::where('user_id', Auth::id())
            ->whereBetween('work_date', [$weekStart->toDateString(), $selectedDate])->get();
        $workedMinutes = $weekRows->sum(fn ($p) => $this->workedMinutes($p));
        $weekTargetMinutes = FrenchWorkCalendar::workingDaysBetween($weekStart, $selected) * config('pointage.daily_target_minutes', 420);
        $balanceMinutes = $workedMinutes - $weekTargetMinutes;
        // Les heures supplémentaires légales se décomptent sur la semaine, au-delà de 35 h de travail effectif.
        $weekOvertimeMinutes = max(0, $workedMinutes - config('pointage.weekly_target_minutes', 2100));
        $overtimeRatePercent = config('pointage.overtime_rate_percent', 25);
        $weekOvertimeRestMinutes = (int) round($weekOvertimeMinutes * (1 + ($overtimeRatePercent / 100)));

        $monthStart = $selected->copy()->startOfMonth();
        $monthRows = Pointage::where('user_id', Auth::id())
            ->whereBetween('work_date', [$monthStart->toDateString(), $selectedDate])->get();
        $monthWorkedMinutes = $monthRows->sum(fn ($p) => $this->workedMinutes($p));
        $monthTargetMinutes = FrenchWorkCalendar::workingDaysBetween($monthStart, $selected) * config('pointage.daily_target_minutes', 420);
        $monthBalanceMinutes = $monthWorkedMinutes - $monthTargetMinutes;

        $history = Pointage::where('user_id', Auth::id())->orderByDesc('work_date')->limit(8)->get();
        $previousDate = $selected->copy()->subDay()->toDateString();
        $nextDate = $selected->copy()->addDay()->toDateString();
        $selectedLabel = $selected->locale('fr')->translatedFormat('l d F');
        $holidayName = FrenchWorkCalendar::holidayName($selected);

        return view('pointage.index', compact(
            'pointage', 'workedMinutes', 'balanceMinutes', 'history', 'monthWorkedMinutes',
            'monthTargetMinutes', 'monthBalanceMinutes', 'selectedDate', 'selectedLabel',
            'previousDate', 'nextDate', 'holidayName', 'weekTargetMinutes',
            'weekOvertimeMinutes', 'weekOvertimeRestMinutes', 'overtimeRatePercent'
        ));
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
        $start = Carbon::createFromFormat('Y-m-d H:i', $date.' '.$data['start_time'], self::TZ);
        $end = !empty($data['end_time']) ? Carbon::createFromFormat('Y-m-d H:i', $date.' '.$data['end_time'], self::TZ) : null;
        if ($end && $end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages(['end_time' => 'La fin de poste doit être après la prise de poste.']);
        }

        $p->started_at = $start;
        $p->ended_at = $end;
        $p->planned_end_time = ($data['end_time'] ?? '16:00').':00';
        $p->pause_minutes = (int) $data['pause_minutes'];
        $p->note = $data['note'] ?? null;
        $p->save();

        return redirect()->route('pointage.index', ['date' => $date])->with('success', 'Pointage de la journée enregistré.');
    }

    public function history(Request $request)
    {
        $monthInput = $request->query('month', now(self::TZ)->format('Y-m'));
        try { $month = Carbon::createFromFormat('!Y-m', $monthInput, self::TZ); }
        catch (\Throwable $e) { $month = now(self::TZ)->startOfMonth(); }

        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();
        $days = Pointage::where('user_id', Auth::id())
            ->whereBetween('work_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('work_date')->get()->keyBy(fn ($p) => $p->work_date->format('Y-m-d'));

        $calendarStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $calendarEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);
        $calendar = [];
        for ($date = $calendarStart->copy(); $date->lte($calendarEnd); $date->addDay()) {
            $key = $date->toDateString();
            $p = $days->get($key);
            $calendar[] = [
                'date' => $date->copy(), 'inMonth' => $date->month === $month->month,
                'pointage' => $p, 'minutes' => $p ? $this->workedMinutes($p) : null,
                'holiday' => FrenchWorkCalendar::holidayName($date),
            ];
        }
        $monthWorkedMinutes = $days->sum(fn ($p) => $this->workedMinutes($p));
        $monthTargetMinutes = FrenchWorkCalendar::workingDaysBetween($monthStart, $monthEnd) * config('pointage.daily_target_minutes', 420);
        $monthBalanceMinutes = $monthWorkedMinutes - $monthTargetMinutes;

        return view('pointage.history', compact('month', 'calendar', 'monthWorkedMinutes', 'monthTargetMinutes', 'monthBalanceMinutes'));
    }

    public function summary(Request $request)
    {
        $today = now(self::TZ);
        $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $weekRows = Pointage::where('user_id', Auth::id())->whereBetween('work_date', [$weekStart->toDateString(), $today->toDateString()])->get();
        $workedMinutes = $weekRows->sum(fn ($p) => $this->workedMinutes($p));
        $weekTargetMinutes = FrenchWorkCalendar::workingDaysBetween($weekStart, $today) * config('pointage.daily_target_minutes', 420);
        $balanceMinutes = $workedMinutes - $weekTargetMinutes;
        $weekOvertimeMinutes = max(0, $workedMinutes - config('pointage.weekly_target_minutes', 2100));

        $monthStart = $today->copy()->startOfMonth();
        $monthRows = Pointage::where('user_id', Auth::id())->whereBetween('work_date', [$monthStart->toDateString(), $today->toDateString()])->get();
        $monthWorkedMinutes = $monthRows->sum(fn ($p) => $this->workedMinutes($p));
        $monthTargetMinutes = FrenchWorkCalendar::workingDaysBetween($monthStart, $today) * config('pointage.daily_target_minutes', 420);
        $monthBalanceMinutes = $monthWorkedMinutes - $monthTargetMinutes;

        $year = (int) $request->query('year', 2027);
        if ($year < 2020 || $year > 2100) $year = 2027;
        $yearStart = Carbon::create($year, 1, 1, 0, 0, 0, self::TZ);
        $yearEnd = Carbon::create($year, 12, 31, 23, 59, 59, self::TZ);
        $yearRows = Pointage::where('user_id', Auth::id())->whereBetween('work_date', [$yearStart->toDateString(), $yearEnd->toDateString()])->get();
        $annualWorkedMinutes = $yearRows->sum(fn ($p) => $this->workedMinutes($p));
        $annualTargetMinutes = FrenchWorkCalendar::workingDaysBetween($yearStart, $yearEnd) * config('pointage.daily_target_minutes', 420);
        $annualBalanceTargetMinutes = $year < $today->year
            ? $annualTargetMinutes
            : ($year === $today->year
                ? FrenchWorkCalendar::workingDaysBetween($yearStart, $today) * config('pointage.daily_target_minutes', 420)
                : 0);
        $annualBalanceMinutes = $annualWorkedMinutes - $annualBalanceTargetMinutes;
        $weeks = $yearRows->groupBy(fn ($p) => $p->work_date->copy()->startOfWeek(Carbon::MONDAY)->toDateString());
        $annualOvertimeMinutes = $weeks->sum(fn ($rows) => max(0, $rows->sum(fn ($p) => $this->workedMinutes($p)) - config('pointage.weekly_target_minutes', 2100)));
        $holidays = FrenchWorkCalendar::holidays($year);
        $overtimeRatePercent = config('pointage.overtime_rate_percent', 25);
        $annualRestMinutes = (int) round($annualOvertimeMinutes * (1 + ($overtimeRatePercent / 100)));

        return view('pointage.summary', compact(
            'workedMinutes', 'balanceMinutes', 'weekTargetMinutes', 'weekOvertimeMinutes',
            'monthWorkedMinutes', 'monthTargetMinutes', 'monthBalanceMinutes', 'year',
            'annualWorkedMinutes', 'annualTargetMinutes', 'annualBalanceTargetMinutes', 'annualBalanceMinutes',
            'annualOvertimeMinutes', 'annualRestMinutes', 'holidays', 'overtimeRatePercent'
        ));
    }

    public function action(Request $request)
    {
        $data = $request->validate(['action' => 'required|in:start,end', 'time' => 'required|date_format:H:i']);
        $p = $this->getOrCreateToday();
        $field = $data['action'] === 'start' ? 'started_at' : 'ended_at';
        if ($data['action'] === 'end' && !$p->started_at) throw ValidationException::withMessages(['action' => 'Enregistre d’abord ta prise de poste.']);
        $timestamp = Carbon::createFromFormat('Y-m-d H:i', $p->work_date->format('Y-m-d').' '.$data['time'], self::TZ);
        if ($data['action'] === 'end' && $p->started_at && $timestamp->lessThanOrEqualTo($p->started_at)) throw ValidationException::withMessages(['time' => 'La fin de poste doit être après la prise de poste.']);
        $p->{$field} = $timestamp;
        $p->save();
        return redirect()->route('pointage.index')->with('success', 'Horaire enregistré.');
    }

    public function adjust(Request $request)
    {
        $data = $request->validate(['minutes' => 'nullable|integer|in:-60,-30,30,60', 'custom_time' => 'nullable|date_format:H:i']);
        if (!isset($data['minutes']) && empty($data['custom_time'])) throw ValidationException::withMessages(['custom_time' => 'Choisis un ajustement ou une heure personnalisée.']);
        $p = $this->getOrCreateToday();
        if (!empty($data['custom_time'])) $p->planned_end_time = $data['custom_time'].':00';
        else $p->planned_end_time = Carbon::createFromFormat('H:i:s', $p->planned_end_time ?: '16:00:00')->addMinutes((int) $data['minutes'])->format('H:i:s');
        $p->save();
        return back()->with('success', 'Heure prévue mise à jour.');
    }

    public function pause(Request $request)
    {
        $data = $request->validate(['pause_minutes' => 'required|integer|in:0,15,30,45,60,75,90,120']);
        $p = $this->getOrCreateToday(); $p->pause_minutes = (int) $data['pause_minutes']; $p->save();
        return back()->with('success', 'Durée de pause enregistrée.');
    }

    public function note(Request $request)
    {
        $data = $request->validate(['note' => 'nullable|string|max:2000']);
        $p = $this->getOrCreateToday(); $p->note = $data['note'] ?? null; $p->save();
        return back()->with('success', 'Note enregistrée.');
    }

    private function getOrCreateDate(string $date): Pointage
    {
        if ($existing = $this->findDay($date)) return $existing;
        try {
            return Pointage::create(['user_id' => Auth::id(), 'work_date' => $date, 'planned_end_time' => '16:00:00', 'pause_minutes' => 60]);
        } catch (QueryException $e) { if ($existing = $this->findDay($date)) return $existing; throw $e; }
    }

    private function getOrCreateToday(): Pointage { return $this->getOrCreateDate(now(self::TZ)->toDateString()); }
    private function findDay(string $date): ?Pointage { return Pointage::where('user_id', Auth::id())->whereDate('work_date', $date)->first(); }
    private function workedMinutes(Pointage $p): int
    {
        if (!$p->started_at || !$p->ended_at) return 0;
        return max(0, $p->started_at->diffInMinutes($p->ended_at) - (int) ($p->pause_minutes ?? 60));
    }
}
