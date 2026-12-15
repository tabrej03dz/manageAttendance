@extends('dashboard.layout.root')
@section('content')
<div class="container-fluid py-3">
    <h3>Attendance Reminders</h3>
    <p>Set a cutoff time. Employees checking in after it receive a personalised message immediately. Times use the selected timezone.</p>
    <a href="{{ route('attendance-reminders.inbox') }}">My notifications</a>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @php($forms = collect([null])->concat($rules))
    @foreach($forms as $rule)
    <div class="card my-3"><div class="card-body">
        <h5>{{ $rule ? $rule->title : 'Add reminder' }}</h5>
        <form method="POST" action="{{ $rule ? route('attendance-reminders.update', $rule) : route('attendance-reminders.store') }}">
            @csrf @if($rule) @method('PUT') @endif
            <div class="row">
                <div class="col-md-4"><label>Office</label><select name="office_id" class="form-control" required>
                    @foreach($offices as $office)<option value="{{ $office->id }}" @selected($rule && $rule->office_id == $office->id)>{{ $office->name }}</option>@endforeach
                </select></div>
                <div class="col-md-4"><label>Title</label><input class="form-control" name="title" value="{{ $rule->title ?? 'Late arrival reminder' }}" maxlength="120" required></div>
                <div class="col-md-4"><label>Trigger</label><select name="type" class="form-control">
                    <option value="late_check_in" @selected(!$rule || $rule->type === 'late_check_in')>Late check-in</option>
                    <option value="late_lunch_return" @selected($rule && $rule->type === 'late_lunch_return')>Late return from lunch / break</option>
                </select></div>
                <div class="col-md-4 mt-2"><label>After this time</label><input type="time" name="time" class="form-control" value="{{ $rule ? substr($rule->time, 0, 5) : '10:10' }}" required></div>
                <div class="col-md-4 mt-2"><label>Valid until (same day)</label><input type="time" name="until" class="form-control" value="{{ $rule ? substr($rule->until, 0, 5) : '23:59' }}" required></div>
                <div class="col-md-4 mt-2"><label>Timezone</label><input name="timezone" class="form-control" value="{{ $rule->timezone ?? 'Asia/Kolkata' }}" required></div>
            </div>
            <label class="mt-3">Message</label>
            <textarea name="message" class="form-control" rows="3" maxlength="2000" required>{{ $rule->message ?? 'Hello {name}, your check-in is at {actual_time}. Please arrive by {time}.' }}</textarea>
            <small>Available: {name}, {time}, {actual_time}, {date}. Name is added automatically if omitted.</small>
            <div class="mt-3"><label>Employees (leave unselected for everyone in this office)</label>
            <select name="employee_ids[]" class="form-control" multiple size="4">
                @foreach($employees as $employee)<option data-office="{{ $employee->office_id }}" value="{{ $employee->id }}" @selected($rule && in_array($employee->id, $rule->employee_ids ?? []))>{{ $employee->name }} (#{{ $employee->id }})</option>@endforeach
            </select></div>
            <div class="mt-3"><label>Status</label><select name="enabled"><option value="1" @selected(!$rule || $rule->enabled)>Enabled</option><option value="0" @selected($rule && !$rule->enabled)>Disabled</option></select>
            <button class="btn btn-primary ml-3" type="submit">{{ $rule ? 'Save changes' : 'Create reminder' }}</button></div>
        </form>
    </div></div>
    @endforeach
    <p>One message per rule, employee and day. Use separate time windows for morning and afternoon to prevent overlapping messages. Break-return reminders use the End Break action.</p>
</div>
<script>
document.querySelectorAll('select[name="office_id"]').forEach(office => {
    const filter = () => office.form.querySelectorAll('[data-office]').forEach(option => {
        option.hidden = option.dataset.office !== office.value;
        option.disabled = option.hidden;
        if (option.hidden) option.selected = false;
    });
    office.addEventListener('change', filter); filter();
});
</script>
@endsection
