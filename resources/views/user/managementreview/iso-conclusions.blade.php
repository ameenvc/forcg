@if($isoReady && $isoStandards)
<section class="management-review-card mb-3" id="iso-conclusions" aria-labelledby="iso-conclusions-title">
    <h2 id="iso-conclusions-title">ISO review conclusions</h2>
    @foreach($isoStandards as $standard)
        @php
            $key = \Illuminate\Support\Str::slug($standard);
            $conclusion = $isoConclusions->get($standard);
            $commitment = $decisions->firstWhere('source', 'iso-'.$key);
            $restoreIso = old('standard') === $standard;
            $conclusionFields = ['suitability' => 'Continuing suitability', 'adequacy' => 'Continuing adequacy', 'effectiveness' => 'Continuing effectiveness', 'changes' => 'Approved changes and improvements', 'resources' => 'Approved resources'];
        @endphp
        <details class="management-review-decision" @if($restoreIso) open @endif>
            <summary><strong>{{ $standard }}</strong> · {{ $conclusion ? $conclusion->edition : 'Conclusion pending' }}</summary>
            @if($canManageConclusions && $data->status === 'Scheduled')
                <form class="mt-2" method="post" action="{{ route('management.iso-conclusion.save', $data->id) }}">
                    @csrf
                    <input type="hidden" name="standard" value="{{ $standard }}">
                    @if($restoreIso && $errors->any())
                        <ul class="alert alert-danger">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    @endif
                    <div class="form-group">
                        <label for="{{ $key }}-edition">Applicable edition and amendments</label>
                        <input id="{{ $key }}-edition" class="form-control" name="edition" maxlength="120" value="{{ $restoreIso ? old('edition') : optional($conclusion)->edition }}" required>
                        <small>Use the edition and amendments in your controlled standards register.</small>
                    </div>
                    @foreach($conclusionFields as $field => $label)
                        <div class="form-group">
                            <label for="{{ $key }}-{{ $field }}">{{ $label }}</label>
                            <textarea id="{{ $key }}-{{ $field }}" class="form-control" name="{{ $field }}" rows="2" maxlength="4000" @if(in_array($field, ['suitability', 'adequacy', 'effectiveness'])) required @endif>{{ $restoreIso ? old($field) : optional($conclusion)->$field }}</textarea>
                        </div>
                    @endforeach
                    @if($commitment)
                        <p><a href="#decision-{{ $commitment->id }}">Open tracked commitment</a></p>
                    @elseif($effectivenessReady && $decisionOwners->isNotEmpty())
                        <details class="mb-2" @if($restoreIso && old('commitment')) open @endif>
                            <summary>Assign a follow-up commitment</summary>
                            <label for="{{ $key }}-commitment">Commitment</label>
                            <textarea id="{{ $key }}-commitment" class="form-control" name="commitment" maxlength="10000" rows="2">{{ $restoreIso ? old('commitment') : '' }}</textarea>
                            <label for="{{ $key }}-owner">Owner</label>
                            <select id="{{ $key }}-owner" class="form-control" name="commitment_owner">
                                <option value="">Select owner</option>
                                @foreach($decisionOwners as $owner)
                                    <option value="{{ $owner->id }}" @if($restoreIso && old('commitment_owner') == $owner->id) selected @endif>{{ $owner->name }}</option>
                                @endforeach
                            </select>
                            <label for="{{ $key }}-due">Due date</label>
                            <input id="{{ $key }}-due" type="date" class="form-control" name="commitment_due" value="{{ $restoreIso ? old('commitment_due') : '' }}">
                        </details>
                    @endif
                    <button class="btn btn-sm btn-primary" type="submit">Save conclusion</button>
                </form>
            @elseif($conclusion)
                <dl class="mt-2">
                    @foreach($conclusionFields as $field => $label)
                        @if($conclusion->$field)<dt>{{ $label }}</dt><dd>{{ $conclusion->$field }}</dd>@endif
                    @endforeach
                </dl>
                <small>Recorded by {{ $conclusion->recorded_by }}</small>
            @endif
        </details>
    @endforeach
</section>
@endif
