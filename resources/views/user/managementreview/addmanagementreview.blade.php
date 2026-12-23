@extends('layouts.multiselect')
@section('content')
@component('user.managementreview.frame', ['reviewTitle' => 'Schedule management review', 'reviewIcon' => 'fa-calendar-plus', 'reviewBack' => route('management.meetings')])
<form class="management-review-schedule" action="{{ route('insertmanagementreview') }}" method="post" id="management-review-schedule">
    @csrf
    @if($reviewInput)
        <input type="hidden" name="review_source" value="{{ $reviewInput['source'] }}">
        <div class="management-review-card">
            <h2><i class="fa fa-list-ul" aria-hidden="true"></i>Item to add to the agenda</h2>
            <p class="management-review-empty">{{ $reviewInput['name'] }} · {{ $reviewInput['label'] }}</p>
        </div>
    @endif
    @if($errors->any() || session('msg'))
        <div class="alert alert-danger" role="alert">
            @if(session('msg'))<p>{{ session('msg') }}</p>@endif
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <section class="management-review-card">
        <h2><i class="fa fa-calendar-alt" aria-hidden="true"></i>Meeting details</h2>
        <div class="management-review-fields">
            <div>
                <label for="date">Date <span aria-hidden="true">*</span></label>
                <input type="date" class="form-control" id="date" name="date" value="{{ old('date') }}" required>
            </div>
            <div>
                <label for="time">Time (Riyadh) <span aria-hidden="true">*</span></label>
                <input type="time" class="form-control" id="time" name="time" value="{{ old('time') }}" required>
            </div>
            <div>
                <label for="location">Location <span aria-hidden="true">*</span></label>
                <select class="form-control" name="location" id="location" required>
                    <option value="">Select location</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}" {{ old('location') == $location->id ? 'selected' : '' }}>{{ $location->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>

    <section class="management-review-card">
        <h2><i class="fa fa-list-ul" aria-hidden="true"></i>Agenda</h2>
        <fieldset>
            <legend class="management-review-field-label">Agenda types <span aria-hidden="true">*</span></legend>
            <div class="management-review-agenda-types">
                @foreach($types->unique('name') as $type)
                    <label>
                        <input type="checkbox" value="{{ $type->name }}" name="agenda_type[]" {{ in_array($type->name, (array) old('agenda_type', []), true) ? 'checked' : '' }}>
                        {{ $type->name }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <input type="hidden" name="agenda" id="selected-agenda">
        <div class="management-review-agenda-preview">
            <p id="agenda-status" class="management-review-empty" role="status">Select agenda types to preview the meeting agenda.</p>
            <div id="agenda-preview"></div>
            <button type="button" id="edit-agenda-template" class="btn btn-sm btn-outline-primary mt-2" hidden>Edit agenda template</button>
        </div>
    </section>

    <section class="management-review-card">
        <h2><i class="fa fa-users" aria-hidden="true"></i>Attendees</h2>
        <div class="management-review-fields management-review-fields-attendees">
            @foreach([
                ['participants', 'Participants', 'Select participants'],
                ['management_participants', 'Management participants', 'Select management participants'],
            ] as [$field, $label, $placeholder])
                <div>
                    <label for="{{ $field }}">{{ $label }} <span aria-hidden="true">*</span></label>
                    <select data-people-select class="js-select2 form-control" name="{{ $field }}[]" id="{{ $field }}" multiple required data-placeholder="{{ $placeholder }}">
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ in_array($user->id, (array) old($field, [])) ? 'selected' : '' }}>{{ $user->name }}</option>
                        @endforeach
                        @if($field === 'management_participants')
                            <option value="other" {{ in_array('other', (array) old($field, []), true) ? 'selected' : '' }}>Other attendee</option>
                        @endif
                    </select>
                </div>
            @endforeach
            <div data-external-attendee hidden>
                <label for="management_participants_oth">Other attendee name</label>
                <input type="text" class="form-control" id="management_participants_oth" name="management_participants_oth" value="{{ old('management_participants_oth') }}" maxlength="255">
            </div>
            <div data-external-attendee hidden>
                <label for="management_participants_oth_email">Other attendee email</label>
                <input type="email" class="form-control" id="management_participants_oth_email" name="management_participants_oth_email" value="{{ old('management_participants_oth_email') }}" maxlength="255">
            </div>
        </div>
    </section>

    <div class="management-review-form-actions">
        <a class="btn btn-outline-primary" href="{{ route('management.meetings') }}">Cancel</a>
        <button type="submit" class="btn btn-primary" id="schedule-review-submit" disabled>Schedule meeting</button>
    </div>
</form>

<div class="modal fade" id="modifyagendaModal" tabindex="-1" aria-labelledby="modifyagendaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form class="modal-content" id="update_agenda" method="post" action="{{ route('updateagendaajax') }}">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h5" id="modifyagendaModalLabel">Edit agenda template</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
            </div>
            <div class="modal-body">
                <p class="management-review-empty">Changes apply to the shared template.</p>
                <p id="agenda-template-status" role="status"></p>
                <div id="agenda-template-fields"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" disabled>Save template</button>
            </div>
        </form>
    </div>
</div>

<script>
jQuery(function ($) {
    const schedule = document.getElementById('management-review-schedule');
    const agenda = document.getElementById('selected-agenda');
    const status = document.getElementById('agenda-status');
    const preview = $('#agenda-preview');
    const edit = document.getElementById('edit-agenda-template');
    const submit = document.getElementById('schedule-review-submit');
    const template = $('#update_agenda');
    const fields = $('#agenda-template-fields');
    const templateStatus = $('#agenda-template-status');
    const templateSave = template.find('[type=submit]');
    const token = schedule.elements._token.value;
    let lookup;

    function loadAgenda() {
        if (lookup) lookup.abort();
        const types = Array.from(schedule.querySelectorAll('[name="agenda_type[]"]:checked'), input => input.value);
        agenda.value = '';
        preview.empty();
        edit.hidden = true;
        submit.disabled = true;
        status.textContent = types.length ? 'Loading agenda…' : 'Select agenda types to preview the meeting agenda.';
        if (!types.length) return;
        lookup = $.post(@json(route('selectagenda')), {type_value: types, _token: token})
            .done(function (result) {
                if (!result.agenda_id) {
                    status.textContent = 'No template matches these agenda types. Choose a different combination or ask your administrator to configure it.';
                    return;
                }
                agenda.value = result.agenda_id;
                preview.html(result.data);
                edit.hidden = false;
                submit.disabled = false;
                status.textContent = '';
            })
            .fail(function (_, reason) {
                if (reason !== 'abort') status.textContent = 'Could not load the agenda. Change the selection to try again.';
            });
    }

    $(schedule).on('change', '[name="agenda_type[]"]', loadAgenda);
    schedule.addEventListener('submit', function (event) {
        if (!agenda.value) event.preventDefault();
    });
    function syncOtherAttendee() {
        const other = ($('#management_participants').val() || []).includes('other');
        schedule.querySelectorAll('[data-external-attendee]').forEach(function (entry) {
            entry.hidden = !other;
            entry.querySelector('input').disabled = !other;
            entry.querySelector('input').required = other;
        });
    }
    $('#management_participants').on('change', syncOtherAttendee);
    syncOtherAttendee();
    loadAgenda();

    edit.addEventListener('click', function () {
        fields.empty();
        templateSave.prop('disabled', true);
        templateStatus.text('Loading template…');
        $('#modifyagendaModal').modal('show');
        $.post(@json(route('selectagendamodifydata')), {datasid: agenda.value, _token: token})
            .done(function (result) {
                [['detail_type', result.detail_type], ['agenda_points_id', result.main_point_id]].forEach(function ([name, value]) {
                    fields.append($('<input>', {type: 'hidden', name: name, value: value}));
                });
                result.data.forEach(function (point, index) {
                    const id = 'agenda-template-point-' + index;
                    fields.append($('<div>', {class: 'form-group'}).append(
                        $('<label>', {for: id, text: 'Agenda item ' + (index + 1)}),
                        $('<input>', {id: id, class: 'form-control', name: 'points[]', value: point.points, required: true}),
                        $('<input>', {type: 'hidden', name: 'agendaid[]', value: point.id})
                    ));
                });
                templateStatus.text(result.data.length ? '' : 'This template has no agenda items.');
                templateSave.prop('disabled', !result.data.length);
            })
            .fail(function () { templateStatus.text('Could not load the agenda template.'); });
    });

    template.on('submit', function (event) {
        event.preventDefault();
        templateSave.prop('disabled', true);
        $.post(this.action, template.serialize())
            .done(function () { $('#modifyagendaModal').modal('hide'); loadAgenda(); })
            .fail(function () { templateStatus.text('Could not save the template. Try again.'); templateSave.prop('disabled', false); });
    });
});
</script>
@endcomponent
@endsection
