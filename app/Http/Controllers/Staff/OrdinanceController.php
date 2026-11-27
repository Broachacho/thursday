<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Ordinance;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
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
        $sbMembers = $this->sbMembers();
        $publishers = User::withTrashed()->where('role', 'sb_member')->orderBy('name')->pluck('name')
            ->merge(Ordinance::query()->whereNotNull('published_by')->whereDoesntHave('authors')->distinct()->pluck('published_by'))
            ->filter()->unique()->sort()->values();

        $ordinances = Ordinance::query()
            ->when($q !== '', function ($w) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $w->where(fn ($x) => $x->where('number', 'like', $like)->orWhere('title', 'like', $like));
            })
            ->when(in_array($fiscalYear, $fiscalYears->map(fn ($year) => (string) $year)->all(), true), fn ($w) => $w->whereYear('enacted_on', $fiscalYear))
            ->when($publisher !== '' && $publishers->contains($publisher), fn ($w) => $w->where(function ($query) use ($publisher) {
                $query->whereHas('authors', fn ($authors) => $authors->withTrashed()->where('users.name', $publisher))
                    ->orWhere('published_by', $publisher);
            }))
            ->when($category && isset($categories[$category]) && ($categories[$category]['selectable'] ?? true), fn ($w) => $w->where('category', $category))
            ->when($status && in_array($status, Ordinance::STATUSES, true), fn ($w) => $w->where('status', $status))
            ->orderBy('number')->paginate(10)->withQueryString();

        return view('staff.ordinances.index', [
            'ordinances' => $ordinances,
            'fiscalYears' => $fiscalYears,
            'publishers' => $publishers,
            'sbMembers'  => $sbMembers,
            'filters'    => ['q' => $q, 'fiscal_year' => $fiscalYear, 'published_by' => $publisher, 'category' => $category, 'status' => $status],
        ]);
    }

    /** Save a new ordinance as Active. Keywords are cleaned (letters, numbers, spaces and hyphens only). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'number'       => ['required', 'string', 'max:40', 'unique:ordinances,number'],
            'title'        => ['required', 'string', 'max:255'],
            'enacted_on'   => ['nullable', 'date'],
            'published_by' => ['required', 'array', 'min:1'],
            'published_by.*' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->where(fn ($query) => $query
                ->where('role', 'sb_member')->whereNull('deleted_at'))],
            'category'     => ['required', Rule::in($this->selectableCategoryKeys())],
            'keywords'     => ['required', 'string', 'max:500'],
            'file'         => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'number.required'       => 'Please fill in the ordinance number.',
            'number.unique'         => 'An ordinance with this number already exists.',
            'title.required'        => 'Please fill in the title.',
            'published_by.required' => 'Please select at least one SB member.',
            'published_by.min'      => 'Please select at least one SB member.',
            'published_by.*.exists' => 'Select only SB member accounts.',
            'keywords.required'     => 'Please add at least one keyword.',
            'file.required'         => 'Please upload the ordinance PDF.',
        ]);

        $title = $this->normalizeTitle($data['title']);
        if (mb_strlen($title) > 255) {
            return back()->withInput()->withErrors(['title' => 'The title must be 255 characters or fewer, including the required prefix.']);
        }

        $authorIds = array_map('intval', $data['published_by']);
        $authors = User::whereIn('id', $authorIds)
            ->where('role', 'sb_member')->orderBy('name')->get(['id', 'name']);

        $keywords = $this->cleanKeywords($data['keywords']);
        if (! $keywords) {
            return back()->withInput()->withErrors(['keywords' => 'Please add at least one keyword (letters and numbers only).']);
        }

        [$filePath, $fileName] = $this->storePdfFile($request);

        $ordinance = DB::transaction(function () use ($data, $authors, $authorIds, $keywords, $filePath, $fileName) {
            $ordinance = Ordinance::create([
                'number'       => $data['number'],
                'title'        => $title,
                'enacted_on'   => $data['enacted_on'] ?? null,
                'published_by' => $authors->pluck('name')->implode(', '),
                'category'     => $data['category'],
                'status'       => 'Active',
                'keywords'     => $keywords,
                'sections'     => [['n' => 1, 'title' => 'Main provisions', 'text' => 'No text added yet.']],
                'file_path'    => $filePath,
                'file_name'    => $fileName,
            ]);
            $ordinance->authors()->sync($authorIds);

            return $ordinance;
        });

        AuditLogger::activity('Ordinance added', $ordinance->number.' · '.$ordinance->title);

        return redirect()->route('staff.ordinances.show', $ordinance)
            ->with('status', 'Ordinance saved as Active. New concerns will now be matched against it.');
    }

    /** One ordinance: its PDF and record details. */
    public function show(Ordinance $ordinance)
    {
        $authors = $ordinance->authors()->withTrashed()->orderBy('name')->get(['users.id', 'users.name', 'users.is_active', 'users.deleted_at']);
        $sbMembers = $this->sbMembers()->merge($authors)->unique('id')->sortBy('name')->values();

        return view('staff.ordinances.show', [
            'ordinance'     => $ordinance,
            'sbMembers'     => $sbMembers,
            'authorIds'     => $authors->modelKeys(),
            'fileAvailable' => $ordinance->file_path && Storage::disk('local')->exists($ordinance->file_path),
        ]);
    }

    /** Update an existing or imported ordinance's metadata, status, keywords, or PDF. */
    public function update(Request $request, Ordinance $ordinance)
    {
        $existingAuthorIds = $ordinance->authors()->withTrashed()->pluck('users.id')->all();
        $authorExists = Rule::exists('users', 'id')->where(function ($query) use ($existingAuthorIds) {
            $query->where('role', 'sb_member')->where(function ($query) use ($existingAuthorIds) {
                $query->whereNull('deleted_at');
                if ($existingAuthorIds) {
                    $query->orWhereIn('id', $existingAuthorIds);
                }
            });
        });

        $data = $request->validate([
            'number'       => ['required', 'string', 'max:40', Rule::unique('ordinances', 'number')->ignore($ordinance->id)],
            'title'        => ['required', 'string', 'max:255'],
            'enacted_on'   => ['nullable', 'date'],
            'published_by' => ['nullable', 'array'],
            'published_by.*' => ['required', 'integer', 'distinct', $authorExists],
            'category'     => ['required', Rule::in($this->editableCategoryKeys($ordinance))],
            'status'       => ['required', Rule::in(Ordinance::STATUSES)],
            'keywords'     => ['nullable', 'string', 'max:500'],
            'file'         => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'number.required' => 'Please fill in the ordinance number.',
            'number.unique'   => 'An ordinance with this number already exists.',
            'title.required'  => 'Please fill in the title.',
            'published_by.*.exists' => 'Select only SB member accounts.',
        ]);

        $title = $this->normalizeTitle($data['title']);
        if (mb_strlen($title) > 255) {
            return back()->withInput()->withErrors(['title' => 'The title must be 255 characters or fewer, including the required prefix.']);
        }

        $authorIds = array_map('intval', $data['published_by'] ?? []);
        $authors = User::withTrashed()->whereIn('id', $authorIds)
            ->where('role', 'sb_member')->orderBy('name')->get(['id', 'name']);
        $publishedBy = $authors->pluck('name')->implode(', ') ?: null;
        if (! $authorIds && ! $existingAuthorIds) {
            $publishedBy = $ordinance->published_by;
        }
        $rawKeywords = trim((string) ($data['keywords'] ?? ''));
        $keywords = $this->cleanKeywords($rawKeywords);
        if ($rawKeywords !== '' && ! $keywords) {
            return back()->withInput()->withErrors(['keywords' => 'Please add valid keywords (letters and numbers only).']);
        }

        $filePath = $ordinance->file_path;
        $fileName = $ordinance->file_name;
        if ($request->hasFile('file')) {
            $oldPath = $ordinance->file_path;
            [$filePath, $fileName] = $this->storePdfFile($request);
            if ($oldPath && $oldPath !== $filePath && ! Ordinance::where('id', '!=', $ordinance->id)->where('file_path', $oldPath)->exists()) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        DB::transaction(function () use ($ordinance, $data, $title, $publishedBy, $keywords, $filePath, $fileName, $authorIds) {
            $ordinance->update([
                'number'       => $data['number'],
                'title'        => $title,
                'enacted_on'   => $data['enacted_on'] ?? null,
                'published_by' => $publishedBy,
                'category'     => $data['category'],
                'status'       => $data['status'],
                'keywords'     => $keywords,
                'file_path'    => $filePath,
                'file_name'    => $fileName,
            ]);
            $ordinance->authors()->sync($authorIds);
        });

        AuditLogger::activity('Ordinance updated', $ordinance->number.' · '.$ordinance->title);

        return redirect()->route('staff.ordinances.show', $ordinance)
            ->with('status', 'Ordinance updated.');
    }

    private function sbMembers()
    {
        return User::where('role', 'sb_member')->orderBy('name')->get(['id', 'name', 'is_active', 'status', 'deleted_at']);
    }

    private function selectableCategoryKeys(): array
    {
        return collect(config('concerns.categories'))
            ->filter(fn ($category) => $category['selectable'] ?? true)
            ->keys()
            ->all();
    }

    private function editableCategoryKeys(Ordinance $ordinance): array
    {
        return collect($this->selectableCategoryKeys())
            ->push($ordinance->category)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function cleanKeywords(string $raw): array
    {
        return collect(explode(',', $raw))
            ->map(fn ($k) => trim(preg_replace('/[^a-z0-9 -]/', '', mb_strtolower($k))))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function normalizeTitle(string $title): string
    {
        $title = trim($title);

        if (preg_match('/^AN ORDINANCE\b/i', $title)) {
            return preg_replace('/^AN ORDINANCE\b/i', 'AN ORDINANCE', $title, 1) ?? $title;
        }

        return 'AN ORDINANCE '.$title;
    }

    private function storePdfFile(Request $request): array
    {
        if (! $request->hasFile('file')) {
            return [null, null];
        }

        $file = $request->file('file');

        return [$file->store('ordinance-files', 'local'), $file->getClientOriginalName()];
    }

}
