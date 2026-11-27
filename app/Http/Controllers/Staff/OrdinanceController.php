<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Concern;
use App\Models\Ordinance;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

/** The ordinance register: list, add a new ordinance, and view one. */
class OrdinanceController extends Controller
{
    /** The register with search (number or title), category and status filters. */
    public function index(Request $request)
    {
        $q        = trim((string) $request->query('q', ''));
        $category = $request->query('category');
        $status   = $request->query('status');
        $fiscalYear = $request->query('fiscal_year');
        $fiscalYear = is_scalar($fiscalYear) ? (string) $fiscalYear : '';
        $publisher = $request->query('published_by');
        $publisher = is_scalar($publisher) ? (string) $publisher : '';
        $categories = config('concerns.categories');
        $fiscalYears = Ordinance::whereNotNull('enacted_on')->orderByDesc('enacted_on')->pluck('enacted_on')
            ->map(fn ($date) => (int) substr((string) $date, 0, 4))->unique()->values();
        $sbMembers = User::where('role', 'sb_member')->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $publishers = $sbMembers->pluck('name')
            ->merge(Ordinance::whereNotNull('published_by')->distinct()->pluck('published_by'))
            ->filter()->unique()->sort()->values();

        $ordinances = Ordinance::query()
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $w->where(fn ($x) => $x->where('number', 'like', $like)->orWhere('title', 'like', $like));
            })
            ->when(in_array($fiscalYear, $fiscalYears->map(fn ($year) => (string) $year)->all(), true), fn ($w) => $w->whereYear('enacted_on', $fiscalYear))
            ->when($publisher !== '' && $publishers->contains($publisher), fn ($w) => $w->where('published_by', $publisher))
            ->when($category && isset($categories[$category]) && ($categories[$category]['selectable'] ?? true), fn ($w) => $w->where('category', $category))
            ->when($status && in_array($status, Ordinance::STATUSES, true), fn ($w) => $w->where('status', $status))
            ->orderBy('number')->get();

        return view('staff.ordinances.index', [
            'ordinances' => $ordinances,
            'all'        => Ordinance::count(),
            'keywords'   => Ordinance::pluck('keywords')->flatten()->unique()->sort()->values(),
            'fiscalYears' => $fiscalYears,
            'publishers' => $publishers,
            'sbMembers'  => $sbMembers,
            'filters'    => ['q' => $q, 'fiscal_year' => $fiscalYear, 'published_by' => $publisher, 'category' => $category, 'status' => $status],
        ]);
    }

    /** Save a new ordinance. Keywords are cleaned (letters, numbers, spaces and hyphens only). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'number'   => ['required', 'string', 'max:40', 'unique:ordinances,number'],
            'title'    => ['required', 'string', 'max:255'],
            'enacted_on' => ['nullable', 'date'],
            'published_by' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query
                ->where('role', 'sb_member')->where('is_active', true))],
            'category' => ['required', Rule::in(collect(config('concerns.categories'))
                ->filter(fn ($category) => $category['selectable'] ?? true)
                ->keys()->all())],
            'status'   => ['required', Rule::in(Ordinance::STATUSES)],
            'keywords' => ['required', 'string', 'max:500'],
            'file'     => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'number.required'   => 'Please fill in the ordinance number.',
            'number.unique'     => 'An ordinance with this number already exists.',
            'title.required'    => 'Please fill in the title.',
            'published_by.required' => 'Please select the SB member who published this ordinance.',
            'keywords.required' => 'Please add at least one keyword.',
            'file.required'     => 'Please upload the ordinance PDF.',
        ]);

        $publisher = User::whereKey($data['published_by'])
            ->where('role', 'sb_member')->where('is_active', true)->firstOrFail();

        $keywords = collect(explode(',', $data['keywords']))
            ->map(fn ($k) => trim(preg_replace('/[^a-z0-9 -]/', '', mb_strtolower($k))))
            ->filter()->unique()->values()->all();

        if (! $keywords) {
            return back()->withInput()->withErrors(['keywords' => 'Please add at least one keyword (letters and numbers only).']);
        }

        $filePath = null;
        $fileName = null;
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = $file->getClientOriginalName();
            $filePath = $file->store('ordinance-files', 'local');
        }

        $ordinance = Ordinance::create([
            'number'   => $data['number'],
            'title'    => $data['title'],
            'enacted_on' => $data['enacted_on'] ?? null,
            'published_by' => $publisher->name,
            'category' => $data['category'],
            'status'   => $data['status'],
            'keywords' => $keywords,
            'sections' => [['n' => 1, 'title' => 'Main provisions', 'text' => 'No text added yet.']],
            'file_path' => $filePath,
            'file_name' => $fileName,
        ]);

        AuditLogger::activity('Ordinance added', $ordinance->number.' · '.$ordinance->title);

        return redirect()->route('staff.ordinances.show', $ordinance)
            ->with('status', 'Ordinance saved. New concerns will now be matched against it.');
    }

    /** One ordinance: PDF, record details, keywords and the concerns that match it. */
    public function show(Ordinance $ordinance)
    {
        $linked = Concern::whereHas('matches', fn ($w) => $w->where('ordinance_id', $ordinance->id))
            ->latest('submitted_at');

        return view('staff.ordinances.show', [
            'ordinance'   => $ordinance,
            'fileAvailable' => $ordinance->file_path && Storage::disk('local')->exists($ordinance->file_path),
            'linkedCount' => (clone $linked)->count(),
            'linked'      => (clone $linked)->limit(5)->get(['reference', 'barangay']),
        ]);
    }
}
