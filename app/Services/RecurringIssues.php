<?php

namespace App\Services;

use App\Models\Concern;
use App\Models\AppSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Finds problems that keep coming back.
 * One "issue" = one barangay + one category. It counts as recurring when it was reported
 * in at least the configured number of months, with enough reports in each month.
 */
class RecurringIssues
{
    /** The last $months calendar months as ['2026-06' => 'Jun', ...], oldest first. */
    public static function monthLabels(int $months): array
    {
        $out = [];
        $start = now()->startOfMonth()->subMonths($months - 1);

        for ($i = 0; $i < $months; $i++) {
            $m = $start->copy()->addMonths($i);
            $out[$m->format('Y-m')] = $m->format('M');
        }

        return $out;
    }

    /**
     * The recurring issues in the period, longest-recurring first.
     * Each item: key, barangay, category, times (reports), span, first, last, months (reports per month), ordinance_id.
     */
    public function find(int $months, ?string $barangay = null, ?string $category = null): Collection
    {
        $labels = static::monthLabels($months);
        $from   = now()->startOfMonth()->subMonths($months - 1);
        $until  = now();

        $concerns = Concern::filter(['barangay' => $barangay])
            ->whereNull('canonical_concern_id')
            ->with('matches:id,concern_id,ordinance_id,score')
            ->where(function ($query) use ($from) {
                $query->where('submitted_at', '>=', $from)
                    ->orWhereExists(fn ($reports) => $reports
                        ->selectRaw('1')
                        ->from('concern_reports')
                        ->whereColumn('concern_reports.concern_id', 'concerns.id')
                        ->where('concern_reports.created_at', '>=', $from));
            })
            ->get(['id', 'barangay', 'categories', 'submitted_at', 'matched_ordinance_id']);

        $additionalReports = DB::table('concern_reports')
            ->whereIn('concern_id', $concerns->modelKeys())
            ->whereBetween('created_at', [$from, $until])
            ->get(['concern_id', 'created_at']);
        $additionalReportsByConcern = [];
        $additionalReportDates = [];
        foreach ($additionalReports as $report) {
            $date = \Illuminate\Support\Carbon::parse($report->created_at);
            $month = $date->format('Y-m');
            $additionalReportsByConcern[$report->concern_id][$month] =
                ($additionalReportsByConcern[$report->concern_id][$month] ?? 0) + 1;
            $additionalReportDates[$report->concern_id][] = $date;
        }

        // Group the concerns by barangay + category (a concern with 2 categories counts in both)
        $groups = [];
        foreach ($concerns as $c) {
            foreach ($c->categoryKeys() as $cat) {
                if ($category && $cat !== $category) continue;
                $groups[$c->barangay.'|'.$cat][] = $c;
            }
        }

        $min = (int) AppSetting::valueFor(
            'recurring_min_months',
            (string) config('staff.recurring_min_months', 2)
        );
        $minReportsPerMonth = (int) AppSetting::valueFor(
            'recurring_min_reports_per_month',
            (string) config('staff.recurring_min_reports_per_month', 1)
        );
        $out = collect();

        foreach ($groups as $key => $list) {
            [$brgy, $cat] = explode('|', $key, 2);

            $perMonth = array_fill_keys(array_keys($labels), 0);
            foreach ($list as $c) {
                $submittedMonth = $c->submitted_at->format('Y-m');
                if (isset($perMonth[$submittedMonth])) $perMonth[$submittedMonth]++;
                foreach ($additionalReportsByConcern[$c->id] ?? [] as $month => $count) {
                    if (isset($perMonth[$month])) $perMonth[$month] += $count;
                }
            }

            $span = count(array_filter($perMonth, fn ($reports) => $reports >= $minReportsPerMonth));
            if ($span < $min) continue;

            // The ordinance most of these concerns point to
            $ordinanceId = collect($list)->map(fn ($c) => $c->bestOrdinanceId())->filter()
                ->countBy()->sortDesc()->keys()->first();

            $dates = collect($list)
                ->flatMap(fn ($concern) => array_merge(
                    [$concern->submitted_at],
                    $additionalReportDates[$concern->id] ?? []
                ))
                ->filter(fn ($date) => $date >= $from && $date <= $until);

            $out->push([
                'key'          => $key,
                'barangay'     => $brgy,
                'category'     => $cat,
                'times'        => array_sum($perMonth),
                'span'         => $span,
                'first'        => $dates->min(),
                'last'         => $dates->max(),
                'months'       => array_values($perMonth),
                'ordinance_id' => $ordinanceId,
            ]);
        }

        return $out->sort(fn ($a, $b) => [$b['span'], $b['times'], $a['barangay']] <=> [$a['span'], $a['times'], $b['barangay']])->values();
    }
}
