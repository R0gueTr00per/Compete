<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Division;

class PublicScheduleController extends Controller
{
    public function show(Competition $competition)
    {
        $tenant = app('tenant');
        if ($tenant && $competition->organisation_id !== $tenant->id) {
            abort(404);
        }

        if (! $competition->isPublicScheduleAvailable()) {
            return redirect('/portal');
        }

        $divisions = Division::whereHas('competitionEvent', fn ($q) =>
                $q->where('competition_id', $competition->id)
            )
            ->with([
                'competitionEvent',
                'results' => fn ($q) => $q->orderBy('placement'),
                'results.enrolmentEvent.competitor',
            ])
            ->withCount([
                'enrolmentEvents as absent_count'  => fn ($q) => $q->where('removed', true),
                'enrolmentEvents as scoring_count' => fn ($q) => $q->where('removed', false)->whereHas('result', fn ($q2) =>
                    $q2->where(fn ($q3) => $q3
                        ->whereNotNull('total_score')
                        ->orWhereNotNull('win_loss')
                        ->orWhere('disqualified', true)
                        ->orWhere('forfeited', true)
                    )
                ),
            ])
            // A bracket counts once a real match is recorded: not just generated, and not a bye
            ->withExists(['roundRobinMatches as has_played_match' => fn ($q) =>
                $q->whereNotNull('home_result')->whereNotNull('away_enrolment_event_id')
            ])
            ->whereNotIn('status', ['combined'])
            ->whereNotNull('location_label')
            ->orderBy('running_order')
            ->orderBy('code')
            ->get()
            ->each(function (Division $div) {
                // Same signals as the scoring screen, so both agree on what is under way
                $div->in_progress = ! in_array($div->status, ['complete', 'cancelled'])
                    && ($div->status === 'running'
                        || $div->absent_count > 0
                        || $div->scoring_count > 0
                        || $div->has_played_match
                        || ($div->actual_start_at && ! $div->actual_end_at));
            })
            ->groupBy(fn ($div) => $div->location_label ?? 'Unassigned');

        $breaks = $competition->breaks;

        $competition->load('competitionDays');
        $compDays   = $competition->competitionDays->sortBy('date');
        $todayDayId = $compDays->firstWhere('date', now()->toDateString())?->id;
        $initialDay = $compDays->isNotEmpty()
            ? (string) ($todayDayId ?? $compDays->first()?->id ?? 'all')
            : 'all';

        return view('public.schedule', compact('competition', 'divisions', 'breaks', 'compDays', 'initialDay'));
    }
}
