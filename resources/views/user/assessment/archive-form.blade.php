<form method="post" action="{{ url('user/'.$archiveModule.'/deleteactivity') }}" class="px-3 py-2"
      onsubmit="return confirm('Archive this assessment and retain its history?')">
    @csrf
    <input type="hidden" name="val" value="{{ $archiveId }}">
    <label class="small d-block">
        Archive reason
        <input type="text" name="reason" class="form-control form-control-sm" maxlength="1000" required>
    </label>
    <button type="submit" class="btn btn-sm btn-outline-danger">Archive assessment</button>
</form>
