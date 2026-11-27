<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Concern;
use App\Models\IssueFlag;
use App\Models\Ordinance;
use App\Services\AuditLogger;
use App\Services\RecurringIssues;
use App\Services\ReviewAttention;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Problems that keep coming back, even where an ordinance already exists. */
class RecurringController extends Controller
{
    /** The list of recurring issues, the summary, a chart, and details of the selected issue. */
    public function index(Request $request, RecurringIssues $recurring, ReviewAttention $reviewAttention)
    {
        $months   = $request->query('months') === '3' ? 3 : 6;
        $barangay = $request->query('barangay');
        $category = $request->query('category');
        $from     = now()->startOfMonth()->subMonths($months - 1);

        $issues = $recurring->find($months, $barangay, $category);

        $selectedKey = $request->query('issue');
        $selected = is_string($selectedKey) ? $issues->firstWhere('key', $selectedKey) : null;

        $ordinances = Ordinance::whereIn('id', $issues->pluck('ordinance_id')->filter()->unique())->get()->keyBy('id');

        $flags = $selected
            ? IssueFlag::with('user')->where('barangay', $selected['barangay'])->where('category', $selected['category'])->get()->keyBy('type')
            : collect();

        $concerns = Concern::filter(['barangay' => $barangay, 'category' => $category])
            ->whereNull('canonical_concern_id')
            ->where('submitted_at', '>=', $from)
            ->get(['id', 'categories', 'matched_at', 'decision']);
        $attentionSummary = $reviewAttention->summary($request->user(), $concerns);

        return view('staff.recurring', [
            'issues'     => $issues,
            'selected'   => $selected,
            'ordinances' => $ordinances,
            'flags'      => $flags,
            'labels'     => array_values(RecurringIssues::monthLabels($months)),
            'chart'      => collect(range(0, $months - 1))->map(fn ($i) => $issues->sum(fn ($r) => $r['months'][$i]))->all(),
            'months'     => $months,
            'barangay'   => $barangay,
            'category'   => $category,
            'attention'  => $attentionSummary['attention'],
            'gaps'       => $attentionSummary['gaps'],
            'reminders'  => $attentionSummary['reminders'],
        ]);
    }

    /** Flag an issue: "review" (an ordinance exists but the problem persists) or "new_ordinance". */
    public function flag(Request $request)
    {
        $data = $request->validate([
            'type'         => ['required', Rule::in([IssueFlag::REVIEW, IssueFlag::NEW_ORDINANCE])],
            'barangay'     => ['required', Rule::in(config('concerns.barangays'))],
            'category'     => ['required', Rule::in(collect(config('concerns.categories'))
                ->filter(fn ($category) => $category['selectable'] ?? true)
                ->keys()->all())],
            'ordinance_id' => ['nullable', 'exists:ordinances,id'],
        ]);

        IssueFlag::updateOrCreate(
            ['type' => $data['type'], 'barangay' => $data['barangay'], 'category' => $data['category']],
            ['ordinance_id' => $data['ordinance_id'] ?? null, 'user_id' => $request->user()->id]
        );

        AuditLogger::activity(
            $data['type'] === IssueFlag::REVIEW ? 'Recurring issue flagged for review' : 'Recurring issue flagged for a new ordinance',
            $data['barangay'].' · '.(config('concerns.categories')[$data['category']]['label'])
        );

        return back()->with('status', $data['type'] === IssueFlag::REVIEW ? 'Flagged for review.' : 'Noted as a possible new ordinance.');
    }
}
