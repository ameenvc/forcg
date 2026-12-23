<section id="standards-catalogue" class="block block-content" aria-label="Standards and applicability">
    <p>Applicable standards appear first.</p>
    <p><a href="https://www.iso.org/management-system-standards-list.html" target="_blank" rel="noopener noreferrer">Browse the ISO management system standards index</a>. Use <a href="#standards-manual">Add manually</a> for an edition you find there.</p>
    <ul class="list-inline">
        @foreach($catalogueSources as $publisher => $source)
            <li class="list-inline-item">{{ $publisher }} ·
                @if($source['refreshed_at'])
                    Last successful refresh {{ \Carbon\Carbon::parse($source['refreshed_at'])->format('d M Y H:i T') }}
                @elseif($source['configured'])
                    Awaiting first successful refresh
                @else
                    Curated entries
                @endif
            </li>
        @endforeach
    </ul>
    <label for="standards-catalogue-search">Search standards</label>
    <input class="form-control mb-3" id="standards-catalogue-search" type="search" placeholder="Search code, title, edition or publisher…">
    @if($ready)
        <form id="standards-applicability-form" action="{{ route('admin.standards.applicability.save') }}" method="post" class="mb-3">
            @csrf
            <button type="submit" class="btn document-primary" disabled>Save changes</button>
            <span class="text-muted ml-2" role="status" data-standards-unsaved></span>
        </form>
    @endif
    <div class="document-table-scroll">
        <table class="table document-table">
            <thead><tr><th scope="col">Standard</th><th scope="col">Title / coverage</th><th scope="col">Publisher</th><th scope="col">Edition</th><th scope="col">Applicability</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @foreach($standardRows as $row)
                    @php
                        ['entry' => $entry, 'saved' => $saved, 'name' => $name] = $row;
                        [$publisher, $code, $edition, $title, $source] = $entry ?? [
                            null, $saved->code ?? null, $saved->edition ?? null,
                            app(\App\Services\StandardsRegister::class)->framework($saved)['purpose'] ?? 'Custom standard', null,
                        ];
                        $original = !empty($saved->applicable) ? '1' : '0';
                        $pending = collect(is_array(old('changes')) ? old('changes') : [])->first(function ($change) use ($saved, $name) {
                            return is_array($change) && ($saved ? (string) ($change['id'] ?? '') === (string) $saved->id
                                : ($change['catalogue_entry'] ?? null) === $name);
                        });
                        $selected = (string) ($pending['applicable'] ?? $original);
                    @endphp
                    <tr data-standards-catalogue-row>
                        <th scope="row">{{ !$entry && $code && $edition && $name === $code ? $code.':'.$edition : $name }}</th>
                        <td>{{ $title }}</td>
                        <td>@if($source)<a href="{{ $source }}" target="_blank" rel="noopener noreferrer">{{ $publisher }}</a>@else &mdash; @endif</td>
                        <td>{{ $edition ?? 'Not configured' }}@if(!empty($entry[5]))<br><small>{{ $entry[5] }}</small>@endif</td>
                        <td>
                            @if($ready)
                                <select class="form-control {{ $selected === '1' ? 'border-success text-success' : 'text-muted' }}"
                                    data-standard-applicability data-original="{{ $original }}"
                                    @if($saved) data-standard-id="{{ $saved->id }}" @else data-catalogue-entry="{{ $name }}" @endif
                                    aria-label="Applicability for {{ $name }}">
                                    <option value="0" @if($selected === '0') selected @endif>Not applicable</option>
                                    <option value="1" @if($selected === '1') selected @endif>Applicable</option>
                                </select>
                            @elseif($saved)
                                <span class="badge {{ !empty($saved->applicable) ? 'badge-success' : 'badge-secondary' }}">{{ !empty($saved->applicable) ? 'Applicable' : 'Not applicable' }}</span>
                            @else
                                &mdash;
                            @endif
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-standard-quick-view-open="{{ $loop->index }}" data-standard-name="{{ $name }}" aria-haspopup="dialog">Quick view</button>
                            @if($ready && $saved)
                                @include('admin.standards.configure', ['standard' => $saved])
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p id="standards-catalogue-empty" hidden>No standards match your search.</p>
    <p>For a country-specific FSC Forest Stewardship Standard, confirm the country and applicable edition with FSC and use Add manually.</p>
    @include('admin.standards.quick-view')
</section>
<script>
    document.getElementById('standards-catalogue-search').addEventListener('input', function () {
        const query = this.value.trim().toLowerCase();
        const rows = Array.from(document.querySelectorAll('[data-standards-catalogue-row]'));
        rows.forEach(row => { row.hidden = !row.textContent.toLowerCase().includes(query); });
        document.getElementById('standards-catalogue-empty').hidden = rows.some(row => !row.hidden);
    });

    (() => {
        const form = document.getElementById('standards-applicability-form');
        if (!form) return;
        const fields = [...document.querySelectorAll('[data-standard-applicability]')];
        const changed = () => fields.filter(field => field.value !== field.dataset.original);
        const button = form.querySelector('button[type="submit"]');
        const feedback = form.querySelector('[data-standards-unsaved]');
        const update = () => {
            const count = changed().length;
            button.disabled = !count;
            feedback.textContent = count ? count + (count === 1 ? ' unsaved change' : ' unsaved changes') : '';
        };
        fields.forEach(field => field.addEventListener('change', () => {
            const applicable = field.value === '1';
            field.classList.toggle('text-success', applicable);
            field.classList.toggle('border-success', applicable);
            field.classList.toggle('text-muted', !applicable);
            update();
        }));
        form.addEventListener('submit', event => {
            const changes = changed();
            if (!changes.length) {
                event.preventDefault();
                return;
            }
            changes.forEach((field, index) => {
                const identity = field.dataset.standardId
                    ? ['id', field.dataset.standardId] : ['catalogue_entry', field.dataset.catalogueEntry];
                [identity, ['applicable', field.value]].forEach(([key, value]) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'changes[' + index + '][' + key + ']';
                    input.value = value;
                    form.append(input);
                });
            });
            button.disabled = true;
        });
        update();
    })();
</script>
