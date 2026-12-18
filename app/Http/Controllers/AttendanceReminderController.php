<?php
namespace App\Http\Controllers;

use App\Models\{AttendanceReminder, AttendanceReminderNotice, Office, User};
use App\Services\ChatAccessService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceReminderController extends Controller
{
    private function offices(Request $request)
    {
        $user = $request->user();
        $role = app(ChatAccessService::class)->role($user);
        abort_unless(in_array($role, ['super_admin', 'owner', 'admin'], true), 403);
        $q = Office::query();
        if ($role === 'owner') { $q->where('owner_id', $user->id); }
        elseif ($role === 'admin') { $q->whereKey($user->office_id ?? 0); }
        return $q->orderBy('name')->get(['id', 'name']);
    }

    public function index(Request $request)
    {
        $offices = $this->offices($request);
        $rules = AttendanceReminder::whereIn('office_id', $offices->pluck('id'))->orderBy('time')->get();
        $employees = User::whereIn('office_id', $offices->pluck('id'))->where('status', '1')
            ->orderBy('name')->get(['id', 'name', 'office_id']);
        if ($request->is('api/*')) {
            return response()->json(['success' => true, 'rules' => $rules, 'offices' => $offices, 'employees' => $employees]);
        }
        return view('attendance-reminders.index', compact('rules', 'offices', 'employees'));
    }

    public function store(Request $request) { return $this->save($request); }
    public function update(Request $request, AttendanceReminder $reminder) { return $this->save($request, $reminder); }

    private function save(Request $request, ?AttendanceReminder $reminder = null)
    {
        $officeIds = $this->offices($request)->pluck('id')->all();
        if ($reminder) { abort_unless(in_array($reminder->office_id, $officeIds), 404); }
        $data = $request->validate([
            'office_id' => ['required', 'integer', Rule::in($officeIds)],
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['late_check_in', 'late_lunch_return'])],
            'time' => ['required', 'date_format:H:i'],
            'until' => ['required', 'date_format:H:i', 'after:time'],
            'timezone' => ['required', 'timezone'],
            'message' => ['required', 'string', 'max:2000'],
            'employee_ids' => ['nullable', 'array', 'max:1000'],
            'employee_ids.*' => ['integer', 'distinct'],
            'enabled' => ['required', 'boolean'],
        ]);
        $ids = array_values(array_unique(array_map('intval', $data['employee_ids'] ?? [])));
        $valid = User::where('office_id', $data['office_id'])->whereIn('id', $ids)->count();
        if ($valid !== count($ids)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['employee_ids' => 'Choose employees from the selected office only.']);
        }
        $data['employee_ids'] = $ids ?: null;
        $data['until'] .= ':59';
        if ($reminder) { $reminder->update($data); }
        else { $reminder = AttendanceReminder::create($data + ['created_by' => $request->user()->id]); }
        if ($request->is('api/*')) { return response()->json(['success' => true, 'rule' => $reminder]); }
        return redirect()->route('attendance-reminders.index')->with('success', 'Reminder saved.');
    }

    public function destroy(Request $request, AttendanceReminder $reminder)
    {
        abort_unless(
            $this->offices($request)->pluck('id')->contains($reminder->office_id),
            404
        );

        // Retain the rule row for existing notice foreign keys and message history.
        \Illuminate\Support\Facades\DB::transaction(function () use ($reminder) {
            $reminder->update(['enabled' => false]);
            $reminder->delete();
        });

        if ($request->is('api/*')) {
            return response()->json(['success' => true]);
        }

        return redirect()
            ->route('attendance-reminders.index')
            ->with('success', 'Reminder deleted successfully.');
    }

    public function inbox(Request $request)
    {
        $notices = AttendanceReminderNotice::where('user_id', $request->user()->id)->latest('id')->paginate(30);
        if ($request->is('api/*') || $request->wantsJson()) {
            return response()->json(['success' => true, 'notifications' => $notices,
                'unread_count' => AttendanceReminderNotice::where('user_id', $request->user()->id)->whereNull('read_at')->count()])
                ->header('Cache-Control', 'private, no-store');
        }
        return view('attendance-reminders.inbox', compact('notices'));
    }

    public function read(Request $request, AttendanceReminderNotice $notice)
    {
        abort_unless((int) $notice->user_id === (int) $request->user()->id, 404);
        if (!$notice->read_at) { $notice->update(['read_at' => now()]); }
        return $request->is('api/*') || $request->wantsJson()
            ? response()->json(['success' => true]) : back();
    }
}
