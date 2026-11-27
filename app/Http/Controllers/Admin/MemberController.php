<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AuditLog;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Support\PasswordPolicy;
use Illuminate\Validation\Rule;

/** Admin page for checking and removing accounts. */
class MemberController extends Controller
{
    public function citizenCsvTemplate()
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['name', 'email'], ',', '"', '');
            fputcsv($output, ['Maria Santos', 'maria.santos@example.com'], ',', '"', '');
            fclose($output);
        }, 'citizen-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importCitizens(Request $request)
    {
        $request->validate([
            'citizens_csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $handle = fopen($request->file('citizens_csv')->getRealPath(), 'rb');
        if ($handle === false) {
            return back()->withErrors(['citizen_import' => 'The uploaded CSV could not be read.']);
        }

        $rows = [];
        try {
            $headers = fgetcsv($handle, null, ',', '"', '');
            if (! is_array($headers) || $headers === []) {
                return back()->withErrors(['citizen_import' => 'The CSV file is empty or has no header row.']);
            }

            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
            $headers = array_map(fn ($header) => strtolower(trim((string) $header)), $headers);

            if (count(array_unique($headers)) !== count($headers)) {
                return back()->withErrors(['citizen_import' => 'The CSV contains duplicate column names.']);
            }

            $missingHeaders = array_diff(['name', 'email'], $headers);
            if ($missingHeaders !== []) {
                return back()->withErrors([
                    'citizen_import' => 'The CSV must include these columns: name, email.',
                ]);
            }

            $line = 1;
            while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $line++;
                if (count($values) === 1 && trim((string) $values[0]) === '') {
                    continue;
                }
                if (count($values) > count($headers)) {
                    return back()->withErrors(['citizen_import' => "CSV row {$line} has more values than the header."]);
                }

                $values = array_pad($values, count($headers), '');
                $row = array_combine($headers, $values);
                if (! is_array($row) || collect($row)->every(fn ($value) => trim((string) $value) === '')) {
                    continue;
                }

                $rows[] = ['line' => $line, 'data' => $row];
                if (count($rows) > 20) {
                    return back()->withErrors(['citizen_import' => 'A CSV import can contain at most 20 citizen rows.']);
                }
            }
        } finally {
            fclose($handle);
        }

        if ($rows === []) {
            return back()->withErrors(['citizen_import' => 'The CSV contains no citizen rows to import.']);
        }

        $prepared = [];
        $seenEmails = [];
        $seenUsernames = [];

        foreach ($rows as $item) {
            $row = $item['data'];
            $line = $item['line'];
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            $name = trim((string) ($row['name'] ?? ''));
            $username = '';

            $validationData = [
                'name' => $name,
                'email' => $email,
            ];
            $validator = Validator::make($validationData, [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:190'],
            ]);

            if ($validator->fails()) {
                return back()->withErrors([
                    'citizen_import' => "CSV row {$line}: ".implode(' ', $validator->errors()->all()),
                ]);
            }

            if (isset($seenEmails[$email])) {
                return back()->withErrors(['citizen_import' => "CSV row {$line}: the email address is already in use."]);
            }

            $existingUser = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
            if ($existingUser && $existingUser->role !== 'citizen') {
                return back()->withErrors(['citizen_import' => "CSV row {$line}: the email belongs to a non-citizen account."]);
            }

            $seenEmails[$email] = true;
            if ($existingUser) {
                $prepared[] = [
                    'line' => $line,
                    'name' => $name,
                    'username' => $existingUser->username,
                    'email' => $email,
                    'existing_user_id' => $existingUser->id,
                ];
                continue;
            }

            if ($username === '') {
                $localPart = Str::before($email, '@');
                $base = Str::of($localPart)->lower()->replaceMatches('/[^a-z0-9_-]+/', '_')->trim('_')->substr(0, 60)->toString();
                $base = $base !== '' ? $base : 'citizen';
                $username = $base;
                $suffix = 1;

                while (isset($seenUsernames[strtolower($username)])
                    || User::query()->whereRaw('LOWER(username) = ?', [strtolower($username)])->exists()) {
                    $suffixText = '_'.$suffix++;
                    $username = substr($base, 0, 60 - strlen($suffixText)).$suffixText;
                }
            } elseif (isset($seenUsernames[strtolower($username)])
                || User::query()->whereRaw('LOWER(username) = ?', [strtolower($username)])->exists()) {
                return back()->withErrors(['citizen_import' => "CSV row {$line}: the username is already in use."]);
            }

            $seenUsernames[strtolower($username)] = true;
            $prepared[] = [
                'line' => $line,
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'existing_user_id' => null,
            ];
        }

        $addedToMasterlist = 0;
        foreach ($prepared as $citizen) {
            if ($citizen['existing_user_id'] !== null) {
                $existingUser = User::query()
                    ->whereKey($citizen['existing_user_id'])
                    ->where('role', 'citizen')
                    ->first();

                if (! $existingUser) {
                    return back()->withErrors([
                        'citizen_import' => "CSV row {$citizen['line']}: the existing account changed during import. Please upload the CSV again.",
                    ]);
                }

                if (! $existingUser->is_victoria_masterlist) {
                    $existingUser->forceFill(['is_victoria_masterlist' => true])->save();
                    AuditLogger::security('Citizen added to Victoria masterlist', $existingUser->username);
                    $addedToMasterlist++;
                }

                continue;
            }

            $user = new User([
                'name' => $citizen['name'],
                'username' => $citizen['username'],
                'email' => $citizen['email'],
                'password' => Str::random(64),
                'must_change_password' => true,
                'is_victoria_masterlist' => true,
                'is_active' => false,
                'status' => 'pending',
                'password_changed_at' => null,
                'role' => 'citizen',
            ]);
            $user->save();

            AuditLogger::security('Citizen account imported', $citizen['username']);
            $addedToMasterlist++;
        }

        return back()->with('status', count($prepared).' citizen row(s) processed; '.$addedToMasterlist.' citizen account(s) newly added to Victoria masterlist. Newly created accounts must be activated by email before signing in.');
    }

    public function update(Request $request, User $member)
    {
        $rules = [
            'name' => ['required','string','max:120'],
            'username' => ['required','string','alpha_dash','max:60','unique:users,username,'.$member->id],
            'email' => ['required','email','max:190','unique:users,email,'.$member->id],
            'mobile' => ['nullable','string','max:32','unique:users,mobile,'.$member->id],
        ];
        $data = $request->validate($rules);
        $member->forceFill([
            'name'=>$data['name'],'username'=>$data['username'],'email'=>$data['email'] ?? null,
            'mobile'=>$data['mobile'] ?? null,
        ])->save();
        AuditLogger::security('Account edited',$member->username.' · '.$member->roleLabel());

        return back()->with('status','Account updated.');
    }

    public function updateCommittee(Request $request, User $member)
    {
        abort_unless($member->isSbMember(), 404);

        $data = $request->validate([
            'committee' => ['nullable', 'string', Rule::in(array_keys(config('admin.committees', [])))],
        ]);
        $committee = $data['committee'] ?? null;
        $committees = $committee ? [$committee] : null;
        $previousCommittees = $member->committees ?? [];

        $member->forceFill(['committees' => $committees])->save();

        if ($previousCommittees !== ($committees ?? [])) {
            $previousNames = array_map(
                fn ($key) => config('admin.committees.'.$key.'.name', $key),
                $previousCommittees
            );
            $committeeName = $committee
                ? config('admin.committees.'.$committee.'.name', $committee)
                : 'Unassigned';
            AuditLogger::security(
                'SB committee assignment updated',
                $member->username.' · '.($previousNames ? implode(', ', $previousNames) : 'Unassigned').' → '.$committeeName
            );
        }

        return back()->with('status', 'Committee assignment updated for '.$member->name.'.');
    }

    public function toggle(Request $request, User $member)
    {
        if ($member->isAdmin() && $member->id === $request->user()->id) {
            return back()->withErrors(['members'=>'You cannot deactivate or reactivate your own administrator account.']);
        }
        if ($member->role === 'citizen' && $member->status === 'pending') {
            return back()->withErrors(['members'=>'Citizen accounts must complete email activation before they can be toggled.']);
        }
        if (in_array($member->status, ['pending', 'declined'], true)) {
            return back()->withErrors(['members'=>'Pending or declined municipal staff accounts cannot be toggled.']);
        }
        $deactivate = $member->is_active;
        $member->forceFill([
            'is_active' => ! $deactivate,
            'status' => $deactivate ? 'deactivated' : 'active',
        ])->save();
        AuditLogger::security($deactivate?'Account deactivated':'Account reactivated',$member->username);

        return back()->with('status',$deactivate?'Account deactivated.':'Account reactivated.');
    }

    public function approve(User $member)
    {
        if (! $member->isSbMember() || $member->status !== 'pending') {
            return back()->withErrors(['members'=>'Only pending municipal staff accounts can be approved.']);
        }

        $member->forceFill([
            'is_active' => true,
            'status' => 'active',
        ])->save();
        AuditLogger::security('Municipal staff approved', $member->username);

        return back()->with('status','Municipal staff account approved.');
    }

    public function decline(User $member)
    {
        if (! $member->isSbMember() || $member->status !== 'pending') {
            return back()->withErrors(['members'=>'Only pending municipal staff accounts can be declined.']);
        }

        $member->forceFill([
            'is_active' => false,
            'status' => 'declined',
        ])->save();
        AuditLogger::security('Municipal staff declined', $member->username);

        return back()->with('status','Municipal staff account declined.');
    }

    public function changePassword(Request $request, User $member)
    {
        $data = $request->validateWithBag('changePassword', [
            'change_password_member_id' => ['required', 'in:'.$member->id],
            'password' => ['required', 'confirmed', PasswordPolicy::rule()],
        ], [
            'change_password_member_id.in' => 'The account selection is invalid. Please try again.',
            'password.confirmed' => 'The two passwords do not match.',
            'password.min' => 'Use at least 8 characters.',
        ]);

        $member->forceFill([
            'password' => Hash::make($data['password']),
            'password_changed_at' => now(),
            'must_change_password' => false,
        ])->save();
        AuditLogger::security('Account password changed', $member->username);

        return back()->with('status', 'Password changed for '.$member->username.'.');
    }

    /** Check accounts (read-only: no role changes, no new accounts). */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $role = $request->query('role');
        $status = $request->query('status');
        $members = User::query()
            ->when($q !== '', fn ($query) => $query->where(function ($where) use ($q) {
                $like = '%'.$q.'%';
                $where->where('name','like',$like)->orWhere('username','like',$like)->orWhere('email','like',$like);
            }))
            ->when($role && in_array($role,['citizen','sb_member','admin'],true), fn ($query) => $query->where('role',$role))
            ->when($status && in_array($status,['active','pending','declined','deactivated'],true), fn ($query) => $query->where('status',$status))
            ->orderByDesc('is_active')->orderBy('name')->get();
        return view('admin.members', [
            'members' => $members,
            'sbMembers' => User::query()->where('role', 'sb_member')->orderBy('name')->get(),
            'filters' => ['q'=>$q,'role'=>$role,'status'=>$status],
            'activity' => AuditLog::latest()->limit(10)->get(),
        ]);
    }

    /** Remove an account. Administrator accounts (including your own) cannot be removed here. */
    public function destroy(Request $request, User $member)
    {
        if ($member->isAdmin()) {
            return back()->withErrors(['members' => 'Administrator accounts cannot be deleted.']);
        }
        if ($member->is_active) {
            return back()->withErrors(['members'=>'Deactivate this account before it can be permanently deleted.']);
        }
        $request->validateWithBag('remove', [
            'username_confirm' => ['required','in:'.$member->username],
        ], ['username_confirm.in'=>'The username you typed does not match.']);

        $label = $member->name.' · '.$member->email.' · '.$member->roleLabel();
        $member->delete();

        AuditLogger::security('Account removed', $label);

        return back()->with('status', 'The account was removed. Its history was kept.');
    }
}
