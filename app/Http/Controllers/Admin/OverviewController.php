<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\AppSetting;
use App\Models\Barangay;
use App\Models\Concern;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/** Account details, role, and latest activity for the admin overview. */
class OverviewController extends Controller
{
    /** Marker-map data for the admin overview. */
    public function mapData(): JsonResponse
    {
        $sites = Barangay::where('is_active', true)
            ->orderBy('name')
            ->get(['name', 'latitude', 'longitude'])
            ->map(fn ($site) => [
                'name' => $site->name,
                'latitude' => (float) $site->latitude,
                'longitude' => (float) $site->longitude,
            ])->values();

        $reports = Concern::whereNull('canonical_concern_id')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest('submitted_at')
            ->get(['id', 'reference', 'barangay', 'description', 'latitude', 'longitude', 'reports_count'])
            ->map(fn ($concern) => [
                'id' => $concern->id,
                'reference' => $concern->reference,
                'barangay' => $concern->barangay,
                'title' => 'Concern '.$concern->reference,
                'detail' => Str::limit($concern->description, 140),
                'latitude' => (float) $concern->latitude,
                'longitude' => (float) $concern->longitude,
                'reports_count' => (int) $concern->reports_count,
            ])->values();

        return response()->json([
            'sites' => $sites,
            'reports' => $reports,
            'cleanups' => [],
        ]);
    }

    /** Show the account overview. */
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $tab = $request->query('tab') === 'history' ? 'history' : 'audit';

        $activity = $user->allows('view_audit')
            ? AuditLog::where('type', $tab)->latest()->latest('id')->limit(2)->get()
            : collect();

        $recurringMinMonths = $user->isAdmin()
            ? (int) AppSetting::valueFor('recurring_min_months', (string) config('staff.recurring_min_months', 2))
            : null;
        $recurringMinReportsPerMonth = $user->isAdmin()
            ? (int) AppSetting::valueFor('recurring_min_reports_per_month', (string) config('staff.recurring_min_reports_per_month', 1))
            : null;

        return view('admin.overview', compact(
            'user',
            'tab',
            'activity',
            'recurringMinMonths',
            'recurringMinReportsPerMonth'
        ));
    }
}
