@if(empty($standard->code) || empty($standard->edition))
<details @if((string) old('id') === (string) $standard->id) open @endif>
    <summary>Configure</summary>
    <form class="document-module-form" action="{{ route('admin.standards.save') }}" method="post">
        @csrf
        @include('admin.standards.fields')
    </form>
</details>
@endif
