<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AuditLog;
use App\Services\AuditLogger;
use App\Services\EmailOtpService;
use App\Support\TemporaryPasswordGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** Admin page for checking and removing accounts. */
class MemberController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:120'],
            'username' => ['required','string','alpha_dash','max:60','unique:users,username'],
            'email' => ['required','email','max:190','unique:users,email'],
            'mobile' => ['nullable','string','max:32','unique:users,mobile'],
        ]);
        $temporary = TemporaryPasswordGenerator::generate();
        $member = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'] ?? null,
            'mobile' => $data['mobile'] ?? null,
            'password' => Hash::make($temporary),
            'role' => 'citizen',
            'is_active' => true,
            'status' => 'active',
            'password_changed_at' => now(),
            'verified_at' => now(),
        ]);
        AuditLogger::security('Account created', $member->username.' · '.$member->roleLabel());

        return back()->with('status','Account created.')->with('temporary_password',$temporary);
    }

    public function citizenCsvTemplate()
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['name', 'first_name', 'last_name', 'username', 'email', 'mobile'], ',', '"', '');
            fputcsv($output, ['Maria Santos', 'Maria', 'Santos', 'maria_santos', 'maria.santos@example.com', '09171234567'], ',', '"', '');
            fclose($output);
        }, 'citizen-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importCitizens(Request $request, EmailOtpService $emailOtpService)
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

            $missingHeaders = array_diff(['first_name', 'last_name', 'email'], $headers);
            if ($missingHeaders !== []) {
                return back()->withErrors([
                    'citizen_import' => 'The CSV must include these columns: first_name, last_name, email.',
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
        $seenMobiles = [];

        foreach ($rows as $item) {
            $row = $item['data'];
            $line = $item['line'];
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            $firstName = trim((string) ($row['first_name'] ?? ''));
            $lastName = trim((string) ($row['last_name'] ?? ''));
            $name = trim((string) ($row['name'] ?? '')) ?: trim($firstName.' '.$lastName);
            $mobile = trim((string) ($row['mobile'] ?? '')) ?: null;
            $username = trim((string) ($row['username'] ?? ''));

            $validationData = [
                'name' => $name,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'username' => $username ?: 'generated_username',
                'email' => $email,
                'mobile' => $mobile,
            ];
            $validator = Validator::make($validationData, [
                'name' => ['required', 'string', 'max:120'],
                'first_name' => ['required', 'string', 'max:80'],
                'last_name' => ['required', 'string', 'max:80'],
                'username' => ['required', 'string', 'alpha_dash', 'max:60'],
                'email' => ['required', 'email', 'max:190'],
                'mobile' => ['nullable', 'string', 'max:32'],
            ]);

            if ($validator->fails()) {
                return back()->withErrors([
                    'citizen_import' => "CSV row {$line}: ".implode(' ', $validator->errors()->all()),
                ]);
            }

            if (isset($seenEmails[$email]) || User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return back()->withErrors(['citizen_import' => "CSV row {$line}: the email address is already in use."]);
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

            if ($mobile !== null) {
                if (isset($seenMobiles[$mobile]) || User::query()->where('mobile', $mobile)->exists()) {
                    return back()->withErrors(['citizen_import' => "CSV row {$line}: the mobile number is already in use."]);
                }
                $seenMobiles[$mobile] = true;
            }

            $seenEmails[$email] = true;
            $seenUsernames[strtolower($username)] = true;
            $prepared[] = [
                'line' => $line,
                'name' => $name,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'username' => $username,
                'email' => $email,
                'mobile' => $mobile,
            ];
        }

        foreach ($prepared as $index => $citizen) {
            $temporaryCode = (string) random_int(100000, 999999);
            $user = new User([
                'name' => $citizen['name'],
                'username' => $citizen['username'],
                'email' => $citizen['email'],
                'mobile' => $citizen['mobile'],
                'password' => $temporaryCode,
                'must_change_password' => true,
                'is_active' => true,
                'status' => 'active',
                'password_changed_at' => null,
                'verified_at' => now(),
                'role' => 'citizen',
            ]);
            $user->forceFill([
                'first_name' => $citizen['first_name'],
                'last_name' => $citizen['last_name'],
            ])->save();

            try {
                $emailOtpService->sendTemporaryPassword($citizen['email'], $citizen['name'], $temporaryCode);
            } catch (ValidationException $exception) {
                $user->delete();
                $detail = collect($exception->errors())->flatten()->first();
                $remaining = count($prepared) - $index - 1;
                $message = "Import stopped after {$index} account(s): email delivery failed for CSV row {$citizen['line']}. This row was not added";
                if ($remaining > 0) {
                    $message .= " and {$remaining} remaining row(s) were not processed";
                }
                $message .= '.';
                if ($detail) {
                    $message .= ' '.$detail;
                }

                return back()->withErrors(['citizen_import' => $message]);
            }

            AuditLogger::security('Citizen account imported', $citizen['username']);
        }

        return back()->with('status', count($prepared).' citizen account(s) imported. A temporary sign-in code was emailed to each account.');
    }

    public function update(Request $request, User $member)
    {
        $data = $request->validate([
            'name' => ['required','string','max:120'],
            'username' => ['required','string','alpha_dash','max:60','unique:users,username,'.$member->id],
            'email' => ['required','email','max:190','unique:users,email,'.$member->id],
            'mobile' => ['nullable','string','max:32','unique:users,mobile,'.$member->id],
        ]);
        $member->forceFill([
            'name'=>$data['name'],'username'=>$data['username'],'email'=>$data['email'] ?? null,
            'mobile'=>$data['mobile'] ?? null,
        ])->save();
        AuditLogger::security('Account edited',$member->username.' · '.$member->roleLabel());

        return back()->with('status','Account updated.');
    }

    public function toggle(Request $request, User $member)
    {
        if ($member->isAdmin() && $member->id === $request->user()->id) {
            return back()->withErrors(['members'=>'You cannot deactivate or reactivate your own administrator account.']);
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
            'password' => ['required', 'confirmed', Password::min(8)->numbers()->symbols()],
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
