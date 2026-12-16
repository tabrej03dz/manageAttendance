@extends('dashboard.layout.root')

@section('content')
    @php
        $reminderRules = collect($rules);
        $enabledCount = $reminderRules->filter(fn ($item) => (bool) $item->enabled)->count();
        $forms = collect([null])->concat($reminderRules);
    @endphp

    <style>
        #attendance-reminder-page {
            --ar-primary: #6355df;
            --ar-ink: #18243d;
            --ar-muted: #748096;
            --ar-border: #e7eaf2;
            color: var(--ar-ink);
            max-width: 1440px;
            margin: 0 auto;
            padding: 28px 24px 40px;
        }
        #attendance-reminder-page * { box-sizing: border-box; }
        #attendance-reminder-page [hidden] { display: none !important; }
        #attendance-reminder-page .ar-top,
        #attendance-reminder-page .ar-toolbar,
        #attendance-reminder-page .ar-card-head,
        #attendance-reminder-page .ar-actions,
        #attendance-reminder-page .ar-footer {
            display: flex; align-items: center; justify-content: space-between; gap: 16px;
        }
        #attendance-reminder-page .ar-top { margin-bottom: 24px; flex-wrap: wrap; }
        #attendance-reminder-page .ar-eyebrow {
            color: var(--ar-primary); font-size: 11px; font-weight: 800;
            letter-spacing: 1.5px; text-transform: uppercase; margin-bottom: 7px;
        }
        #attendance-reminder-page h2 { font-size: 27px; font-weight: 800; margin: 0 0 8px; letter-spacing: -.7px; }
        #attendance-reminder-page .ar-subtitle { margin: 0; color: var(--ar-muted); font-size: 13px; line-height: 1.7; }
        #attendance-reminder-page .ar-actions { justify-content: flex-start; flex-wrap: wrap; gap: 9px; }
        #attendance-reminder-page .ar-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            min-height: 40px; border: 1px solid var(--ar-border); border-radius: 11px;
            background: #fff; color: #4c5870; padding: 10px 15px;
            font: inherit; font-size: 12px; font-weight: 700;
            text-decoration: none; cursor: pointer; transition: background .15s, border-color .15s;
        }
        #attendance-reminder-page .ar-btn:hover { background: #f6f7fc; border-color: #cfd4e5; }
        #attendance-reminder-page .ar-btn:focus-visible,
        #attendance-reminder-page .ar-employee:focus-within {
            outline: 3px solid #cec8ff; outline-offset: 3px;
        }
        #attendance-reminder-page .ar-btn-primary { background: var(--ar-primary); border-color: var(--ar-primary); color: #fff; }
        #attendance-reminder-page .ar-btn-primary:hover { background: #5144c7; border-color: #5144c7; }
        #attendance-reminder-page .ar-btn-danger { color: #d25065; border-color: #f1dce1; background: #fff; }
        #attendance-reminder-page .ar-btn-danger:hover { background: #fff3f5; border-color: #eeb7c2; }
        #attendance-reminder-page .ar-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 26px; }
        #attendance-reminder-page .ar-stat { background: #fff; border: 1px solid var(--ar-border); border-radius: 16px; padding: 18px 20px; display: flex; align-items: center; gap: 14px; }
        #attendance-reminder-page .ar-stat-icon,
        #attendance-reminder-page .ar-rule-icon { width: 44px; height: 44px; border-radius: 13px; background: #f0edff; color: var(--ar-primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        #attendance-reminder-page .ar-stat-icon.green { background: #eaf8f2; color: #299474; }
        #attendance-reminder-page .ar-stat-icon.grey { background: #f1f4f8; color: #8792a6; }
        #attendance-reminder-page .ar-stat-label { font-size: 12px; color: var(--ar-muted); margin-bottom: 3px; }
        #attendance-reminder-page .ar-stat-value { font-size: 25px; font-weight: 800; line-height: 1.2; }
        #attendance-reminder-page .ar-toolbar { margin: 0 0 14px; flex-wrap: wrap; }
        #attendance-reminder-page .ar-toolbar-title { font-size: 15px; font-weight: 800; }
        #attendance-reminder-page .ar-toolbar .ar-btn { min-height: 34px; padding: 7px 12px; font-size: 11px; }
        #attendance-reminder-page .ar-card { border: 1px solid var(--ar-border); background: #fff; border-radius: 18px; box-shadow: 0 5px 20px rgba(29, 40, 70, .025); margin-bottom: 16px; }
        #attendance-reminder-page .ar-card-new { border: 1px solid #dcd6fa; }
        #attendance-reminder-page .ar-card-head { padding: 20px 22px; }
        #attendance-reminder-page .ar-head-main { display: flex; align-items: center; gap: 14px; min-width: 0; }
        #attendance-reminder-page .ar-head-copy { min-width: 0; }
        #attendance-reminder-page .ar-title-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        #attendance-reminder-page .ar-title-row h3 { margin: 0; font-size: 15px; font-weight: 800; overflow-wrap: anywhere; }
        #attendance-reminder-page .ar-badge { font-size: 10px; line-height: 1.4; padding: 4px 8px; border-radius: 6px; font-weight: 800; color: #2a8b6a; background: #eaf7f0; white-space: nowrap; }
        #attendance-reminder-page .ar-badge.disabled { color: #8490a5; background: #f0f2f6; }
        #attendance-reminder-page .ar-badge.new { color: var(--ar-primary); background: #efecff; }
        #attendance-reminder-page .ar-meta { display: flex; flex-wrap: wrap; gap: 6px 15px; color: var(--ar-muted); font-size: 11px; margin-top: 8px; }
        #attendance-reminder-page .ar-meta span { display: inline-flex; align-items: center; gap: 5px; }
        #attendance-reminder-page .ar-toggle { flex-shrink: 0; }
        #attendance-reminder-page .ar-toggle .ar-chevron { transition: transform .15s; font-size: 10px; }
        #attendance-reminder-page .ar-toggle[aria-expanded="true"] .ar-chevron { transform: rotate(180deg); }
        #attendance-reminder-page .ar-panel { padding: 0 22px 22px; border-top: 1px solid #f0f1f6; }
        #attendance-reminder-page .ar-section { padding-top: 22px; }
        #attendance-reminder-page .ar-section-heading { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #8c96a9; margin-bottom: 15px; }
        #attendance-reminder-page .ar-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        #attendance-reminder-page .ar-field { min-width: 0; }
        #attendance-reminder-page .ar-field label { display: block; color: #48556d; font-size: 12px; font-weight: 700; margin-bottom: 8px; }
        #attendance-reminder-page .ar-input {
            display: block; width: 100%; min-height: 45px; border: 1px solid #e2e6ef;
            border-radius: 10px; background: #fbfcfe; color: #25334c;
            padding: 10px 12px; font: inherit; font-size: 13px;
        }
        #attendance-reminder-page .ar-input:focus { outline: 0; border-color: #9286ed; box-shadow: 0 0 0 3px #f0edff; background: #fff; }
        #attendance-reminder-page textarea.ar-input { min-height: 112px; resize: vertical; line-height: 1.8; }
        #attendance-reminder-page .ar-hint { color: var(--ar-muted); font-size: 11px; line-height: 1.7; margin-top: 8px; }
        #attendance-reminder-page .ar-tokens { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 10px; align-items: center; }
        #attendance-reminder-page .ar-token { background: #f2f0ff; color: #7466c6; padding: 4px 8px; border-radius: 6px; font: 11px monospace; }
        #attendance-reminder-page .ar-employee-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
        #attendance-reminder-page .ar-employee-head .ar-input { width: 230px; min-height: 37px; font-size: 12px; }
        #attendance-reminder-page .ar-employees { border: 1px solid var(--ar-border); border-radius: 12px; max-height: 210px; overflow-y: auto; padding: 8px; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 4px; }
        #attendance-reminder-page .ar-employee { display: flex; align-items: center; gap: 10px; padding: 10px; border-radius: 8px; margin: 0; cursor: pointer; font-size: 12px; font-weight: 500; color: #526078; overflow-wrap: anywhere; }
        #attendance-reminder-page .ar-employee:hover { background: #f7f6ff; }
        #attendance-reminder-page .ar-employee input { accent-color: var(--ar-primary); width: 16px; height: 16px; flex-shrink: 0; margin: 0; }
        #attendance-reminder-page .ar-employee:has(input:checked) { background: #f0edff; color: #5647bb; }
        #attendance-reminder-page .ar-employee-empty { grid-column: 1 / -1; padding: 14px; color: var(--ar-muted); font-size: 12px; }
        #attendance-reminder-page .ar-selection-summary { font-size: 11px; color: #8175c4; }
        #attendance-reminder-page .ar-footer { border-top: 1px solid #eff1f6; padding-top: 18px; margin-top: 22px; flex-wrap: wrap; }
        #attendance-reminder-page .ar-footer .ar-input { width: 140px; min-height: 40px; font-size: 12px; }
        #attendance-reminder-page .ar-status { display: flex; align-items: center; gap: 10px; font-size: 12px; color: var(--ar-muted); }
        #attendance-reminder-page .ar-delete { margin: 14px 0 0; text-align: right; }
        #attendance-reminder-page .ar-note { display: flex; align-items: flex-start; gap: 10px; color: #7d879b; font-size: 12px; line-height: 1.8; padding: 5px 2px; }
        #attendance-reminder-page .ar-note i { color: #9b92d1; margin-top: 4px; }
        #attendance-reminder-page .ar-alert { border-radius: 12px; padding: 13px 16px; margin-bottom: 18px; font-size: 13px; line-height: 1.7; }
        #attendance-reminder-page .ar-alert-success { color: #267d60; background: #ecf8f1; border: 1px solid #d4efdf; }
        #attendance-reminder-page .ar-alert-error { color: #bc4d60; background: #fff2f4; border: 1px solid #f6dce2; }
        #attendance-reminder-page .ar-alert ul { margin: 4px 0 0; padding-left: 18px; }
        #attendance-reminder-page .ar-empty { font-size: 12px; color: var(--ar-muted); margin: 4px 0 18px; }
        @media (max-width: 900px) {
            #attendance-reminder-page .ar-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 600px) {
            #attendance-reminder-page { padding: 20px 10px 30px; }
            #attendance-reminder-page h2 { font-size: 23px; }
            #attendance-reminder-page .ar-stats { gap: 7px; }
            #attendance-reminder-page .ar-stat { padding: 12px 9px; gap: 8px; }
            #attendance-reminder-page .ar-stat-icon { display: none; }
            #attendance-reminder-page .ar-stat-label { font-size: 10px; }
            #attendance-reminder-page .ar-stat-value { font-size: 22px; }
            #attendance-reminder-page .ar-grid,
            #attendance-reminder-page .ar-employees { grid-template-columns: minmax(0, 1fr); }
            #attendance-reminder-page .ar-card-head { padding: 16px 14px; align-items: flex-start; gap: 10px; }
            #attendance-reminder-page .ar-rule-icon { display: none; }
            #attendance-reminder-page .ar-head-main { gap: 0; }
            #attendance-reminder-page .ar-title-row h3 { font-size: 13px; }
            #attendance-reminder-page .ar-toggle { padding: 8px 10px; min-height: 34px; font-size: 10px; }
            #attendance-reminder-page .ar-panel { padding: 0 14px 18px; }
            #attendance-reminder-page .ar-employee-head .ar-input { width: 100%; }
            #attendance-reminder-page .ar-top > .ar-actions { width: 100%; }
        }
    </style>

    <div id="attendance-reminder-page">
        <div class="ar-top">
            <div>
                <div class="ar-eyebrow">Team attendance</div>
                <h2>Attendance Reminders</h2>
                <p class="ar-subtitle">A timely nudge. A more punctual team.</p>
            </div>
            <div class="ar-actions">
                <a href="{{ route('attendance-reminders.inbox') }}" class="ar-btn">
                    <i class="far fa-envelope" aria-hidden="true"></i> My notifications
                </a>
                <button type="button" class="ar-btn ar-btn-primary" data-ar-add>
                    <i class="fas fa-plus" aria-hidden="true"></i> Add reminder
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="ar-alert ar-alert-success" role="status">
                <i class="fas fa-check-circle" aria-hidden="true"></i> {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="ar-alert ar-alert-error" role="alert">
                Please check the following:
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="ar-stats">
            <div class="ar-stat">
                <div class="ar-stat-icon"><i class="far fa-bell" aria-hidden="true"></i></div>
                <div><div class="ar-stat-label">Total reminders</div><div class="ar-stat-value">{{ $reminderRules->count() }}</div></div>
            </div>
            <div class="ar-stat">
                <div class="ar-stat-icon green"><i class="fas fa-check" aria-hidden="true"></i></div>
                <div><div class="ar-stat-label">Enabled</div><div class="ar-stat-value">{{ $enabledCount }}</div></div>
            </div>
            <div class="ar-stat">
                <div class="ar-stat-icon grey"><i class="fas fa-pause" aria-hidden="true"></i></div>
                <div><div class="ar-stat-label">Disabled</div><div class="ar-stat-value">{{ $reminderRules->count() - $enabledCount }}</div></div>
            </div>
        </div>

        <div class="ar-toolbar">
            <div class="ar-toolbar-title">Your reminders</div>
            <div class="ar-actions">
                <button type="button" class="ar-btn" data-ar-expand-all><i class="fas fa-angle-double-down" aria-hidden="true"></i> Show all</button>
                <button type="button" class="ar-btn" data-ar-collapse-all><i class="fas fa-angle-double-up" aria-hidden="true"></i> Hide all</button>
            </div>
        </div>

        @foreach($forms as $rule)
            @php
                $formKey = $rule ? 'rule-'.$rule->id : 'new';
                $panelId = 'ar-panel-'.$formKey;
                $restoreInput = $errors->any() && old('ui_form') === $formKey;
                $isOpen = $restoreInput;
                $value = fn ($field, $default) => $restoreInput ? old($field, $default) : $default;
                $selectedEmployees = $restoreInput
                    ? (array) old('employee_ids', [])
                    : ($rule->employee_ids ?? []);
                $selectedEmployees = array_map('strval', $selectedEmployees);
                $officeName = $rule ? optional($offices->firstWhere('id', $rule->office_id))->name : null;
            @endphp
            <div class="ar-card {{ $rule ? '' : 'ar-card-new' }}" data-ar-card>
                <div class="ar-card-head">
                    <div class="ar-head-main">
                        <div class="ar-rule-icon">
                            <i class="{{ $rule ? ($rule->type === 'late_lunch_return' ? 'fas fa-coffee' : 'far fa-clock') : 'fas fa-plus' }}" aria-hidden="true"></i>
                        </div>
                        <div class="ar-head-copy">
                            <div class="ar-title-row">
                                <h3>{{ $rule ? $rule->title : 'Create a new reminder' }}</h3>
                                @if($rule)
                                    <span class="ar-badge {{ $rule->enabled ? '' : 'disabled' }}">{{ $rule->enabled ? 'Enabled' : 'Disabled' }}</span>
                                @else
                                    <span class="ar-badge new">New</span>
                                @endif
                            </div>
                            <div class="ar-meta">
                                @if($rule)
                                    <span><i class="far fa-clock" aria-hidden="true"></i> {{ \Carbon\Carbon::parse($rule->time)->format('h:i A') }} – {{ \Carbon\Carbon::parse($rule->until)->format('h:i A') }}</span>
                                    <span>{{ $rule->type === 'late_lunch_return' ? 'Late lunch return' : 'Late check-in' }}</span>
                                    <span>{{ $officeName ?: 'Office #'.$rule->office_id }}</span>
                                    <span>{{ count($rule->employee_ids ?? []) ? count($rule->employee_ids).' selected' : 'Everyone in office' }}</span>
                                @else
                                    <span>Choose a time, write a message and select your team.</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <button type="button" class="ar-btn ar-toggle" data-ar-toggle="{{ $panelId }}" aria-controls="{{ $panelId }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}">
                        <span data-ar-toggle-label>{{ $isOpen ? 'Hide details' : 'Show details' }}</span>
                        <i class="fas fa-chevron-down ar-chevron" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="ar-panel" id="{{ $panelId }}" @if(!$isOpen) hidden @endif>
                    <form method="POST" data-ar-edit action="{{ $rule ? route('attendance-reminders.update', $rule) : route('attendance-reminders.store') }}">
                        @csrf
                        @if($rule) @method('PUT') @endif
                        <input type="hidden" name="ui_form" value="{{ $formKey }}">

                        <div class="ar-section">
                            <div class="ar-section-heading">01 / Reminder settings</div>
                            <div class="ar-grid">
                                <div class="ar-field">
                                    <label for="{{ $formKey }}-office">Office</label>
                                    <select id="{{ $formKey }}-office" name="office_id" class="ar-input" required>
                                        @foreach($offices as $office)
                                            <option value="{{ $office->id }}" @selected((string) $value('office_id', $rule->office_id ?? $offices->first()?->id) === (string) $office->id)>{{ $office->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="ar-field">
                                    <label for="{{ $formKey }}-title">Reminder title</label>
                                    <input id="{{ $formKey }}-title" name="title" class="ar-input" value="{{ $value('title', $rule->title ?? 'Late arrival reminder') }}" maxlength="120" required>
                                </div>
                                <div class="ar-field">
                                    <label for="{{ $formKey }}-type">Trigger</label>
                                    <select id="{{ $formKey }}-type" name="type" class="ar-input" required>
                                        <option value="late_check_in" @selected($value('type', $rule->type ?? 'late_check_in') === 'late_check_in')>Late check-in</option>
                                        <option value="late_lunch_return" @selected($value('type', $rule->type ?? 'late_check_in') === 'late_lunch_return')>Late return from lunch / break</option>
                                    </select>
                                </div>
                                <div class="ar-field">
                                    <label for="{{ $formKey }}-time">After this time</label>
                                    <input id="{{ $formKey }}-time" type="time" name="time" class="ar-input" value="{{ $value('time', $rule ? substr($rule->time, 0, 5) : '10:10') }}" required>
                                </div>
                                <div class="ar-field">
                                    <label for="{{ $formKey }}-until">Valid until · same day</label>
                                    <input id="{{ $formKey }}-until" type="time" name="until" class="ar-input" value="{{ $value('until', $rule ? substr($rule->until, 0, 5) : '23:59') }}" required>
                                </div>
                                <div class="ar-field">
                                    <label for="{{ $formKey }}-timezone">Timezone</label>
                                    <input id="{{ $formKey }}-timezone" name="timezone" class="ar-input" value="{{ $value('timezone', $rule->timezone ?? 'Asia/Kolkata') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="ar-section ar-field">
                            <div class="ar-section-heading">02 / Personalised message</div>
                            <label for="{{ $formKey }}-message">What should the employee receive?</label>
                            <textarea id="{{ $formKey }}-message" name="message" class="ar-input" rows="3" maxlength="2000" required>{{ $value('message', $rule->message ?? 'Hello {name}, your check-in is at {actual_time}. Please arrive by {time}.') }}</textarea>
                            <div class="ar-tokens">
                                <span class="ar-token">{name}</span><span class="ar-token">{time}</span><span class="ar-token">{actual_time}</span><span class="ar-token">{date}</span>
                            </div>
                            <div class="ar-hint">Use these placeholders in your message. The employee name is added automatically if omitted.</div>
                        </div>

                        <div class="ar-section">
                            <div class="ar-section-heading">03 / Recipients</div>
                            <div class="ar-employee-head">
                                <div class="ar-selection-summary" data-ar-selection aria-live="polite">Everyone in the selected office</div>
                                <input type="search" class="ar-input" data-ar-search placeholder="Search employee…" aria-label="Search employees for {{ $rule ? $rule->title : 'new reminder' }}">
                            </div>
                            <div class="ar-employees">
                                @foreach($employees as $employee)
                                    <label class="ar-employee" data-ar-employee data-office="{{ $employee->office_id }}" data-search="{{ $employee->name }} {{ $employee->id }}">
                                        <input type="checkbox" name="employee_ids[]" value="{{ $employee->id }}" @checked(in_array((string) $employee->id, $selectedEmployees, true))>
                                        <span>{{ $employee->name }} <span style="color:#9ba3b3">#{{ $employee->id }}</span></span>
                                    </label>
                                @endforeach
                                <div class="ar-employee-empty" data-ar-empty hidden>No matching employees in this office.</div>
                            </div>
                            <div class="ar-employee-head" style="margin:10px 0 0">
                                <div class="ar-hint" style="margin:0">Leave everyone unchecked to include all active users in this office.</div>
                                <button type="button" class="ar-btn" data-ar-clear>Use everyone</button>
                            </div>
                        </div>

                        <div class="ar-footer">
                            <div class="ar-status">
                                <label for="{{ $formKey }}-enabled" style="margin:0">Rule status</label>
                                <select id="{{ $formKey }}-enabled" name="enabled" class="ar-input" required>
                                    <option value="1" @selected((string) $value('enabled', $rule ? (int) $rule->enabled : 1) === '1')>Enabled</option>
                                    <option value="0" @selected((string) $value('enabled', $rule ? (int) $rule->enabled : 1) === '0')>Disabled</option>
                                </select>
                            </div>
                            <div class="ar-actions">
                                <button type="button" class="ar-btn" data-ar-toggle="{{ $panelId }}" aria-controls="{{ $panelId }}" aria-expanded="{{ $isOpen ? 'true' : 'false' }}">Hide details</button>
                                <button type="submit" class="ar-btn ar-btn-primary"><i class="fas fa-check" aria-hidden="true"></i> {{ $rule ? 'Save changes' : 'Create reminder' }}</button>
                            </div>
                        </div>
                    </form>

                    @if($rule)
                        <form method="POST" action="{{ route('attendance-reminders.destroy', $rule) }}" class="ar-delete" onsubmit="return confirm('Delete this reminder? Existing employee notifications will remain.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ar-btn ar-btn-danger"><i class="far fa-trash-alt" aria-hidden="true"></i> Delete reminder</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach

        @if($reminderRules->isEmpty())
            <div class="ar-empty">No saved reminders yet. Choose Add reminder to create your first rule.</div>
        @endif
        <div class="ar-note">
            <i class="fas fa-info-circle" aria-hidden="true"></i>
            <span>One message per rule, employee and day. Use separate time windows to avoid overlapping messages. Lunch-return reminders are triggered by End Break.</span>
        </div>
    </div>

    <script>
        (() => {
            const root = document.getElementById('attendance-reminder-page');
            if (!root) return;

            function setPanel(id, open) {
                const panel = document.getElementById(id);
                if (!panel || !root.contains(panel)) return;
                panel.hidden = !open;
                root.querySelectorAll('[data-ar-toggle]').forEach(button => {
                    if (button.dataset.arToggle !== id) return;
                    button.setAttribute('aria-expanded', String(open));
                    const label = button.querySelector('[data-ar-toggle-label]');
                    if (label) label.textContent = open ? 'Hide details' : 'Show details';
                });
            }

            root.addEventListener('click', event => {
                const toggle = event.target.closest('[data-ar-toggle]');
                if (toggle) {
                    const panel = document.getElementById(toggle.dataset.arToggle);
                    if (panel) {
                        const returnFocus = !panel.hidden && panel.contains(toggle);
                        setPanel(panel.id, panel.hidden);
                        if (returnFocus) {
                            const headerButton = panel.closest('[data-ar-card]').querySelector('.ar-card-head [data-ar-toggle]');
                            headerButton?.focus();
                        }
                    }
                }
                if (event.target.closest('[data-ar-expand-all]')) {
                    root.querySelectorAll('.ar-panel').forEach(panel => setPanel(panel.id, true));
                }
                if (event.target.closest('[data-ar-collapse-all]')) {
                    root.querySelectorAll('.ar-panel').forEach(panel => setPanel(panel.id, false));
                }
                if (event.target.closest('[data-ar-add]')) {
                    setPanel('ar-panel-new', true);
                    const panel = document.getElementById('ar-panel-new');
                    panel?.closest('[data-ar-card]').scrollIntoView({behavior: 'smooth', block: 'start'});
                    panel?.querySelector('input[name="title"]')?.focus({preventScroll: true});
                }
            });

            root.addEventListener('invalid', event => {
                const panel = event.target.closest('.ar-panel');
                if (panel) setPanel(panel.id, true);
            }, true);

            root.querySelectorAll('[data-ar-edit]').forEach(form => {
                const office = form.querySelector('[name="office_id"]');
                const search = form.querySelector('[data-ar-search]');
                const rows = [...form.querySelectorAll('[data-ar-employee]')];
                const summary = form.querySelector('[data-ar-selection]');
                const empty = form.querySelector('[data-ar-empty]');

                function refreshEmployees() {
                    const term = search.value.trim().toLocaleLowerCase();
                    let visible = 0;
                    let selected = 0;
                    rows.forEach(row => {
                        const input = row.querySelector('input');
                        const sameOffice = row.dataset.office === office.value;
                        input.disabled = !sameOffice;
                        if (!sameOffice) input.checked = false;
                        row.hidden = !sameOffice || !row.dataset.search.toLocaleLowerCase().includes(term);
                        if (!row.hidden) visible++;
                        if (sameOffice && input.checked) selected++;
                    });
                    empty.hidden = visible > 0;
                    summary.textContent = selected ? `${selected} employee${selected === 1 ? '' : 's'} selected` : 'Everyone in the selected office';
                }

                office.addEventListener('change', refreshEmployees);
                search.addEventListener('input', refreshEmployees);
                rows.forEach(row => row.querySelector('input').addEventListener('change', refreshEmployees));
                form.querySelector('[data-ar-clear]').addEventListener('click', () => {
                    rows.forEach(row => row.querySelector('input').checked = false);
                    refreshEmployees();
                });
                refreshEmployees();
            });
        })();
    </script>
@endsection
