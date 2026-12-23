<details class="energy-editor" data-energy-drafting="{{ $draftKind }}" data-draft-url="{{ $draftUrl }}">
    <summary>Examples and AI drafting help</summary>
    @foreach(config('energy_drafting.'.$draftKind, []) as $title => $example)
        <p><strong>{{ $title }}</strong><br>{{ $example }}</p>
    @endforeach
    <p><small>Examples use illustrative values. Use your own verified measurements and evidence when saving a baseline.</small></p>
    <label for="energy-draft-{{ $draftKind }}">Describe the process, measurement source or available data</label>
    @if(config("mishal.mode")==="openai" && config("mishal.key"))<p><small>The description is sent to the configured AI provider. Leave out confidential details.</small></p>@endif
    <textarea id="energy-draft-{{ $draftKind }}" rows="3" maxlength="1500" data-energy-brief></textarea>
    <button type="button" class="energy-button" data-energy-suggest>Get drafting help</button>
    <p role="status" class="energy-prose" data-energy-draft-result></p>
    <button type="button" class="energy-button" data-energy-apply hidden>Use draft in empty field</button>
</details>
