<span class="procedure-responsibility">
    @foreach(preg_split('~(?<=/)\s*(?=\S)~u', ucfirst($responsibility)) ?: [$responsibility] as $role)
        <span>{{ trim($role) }}</span>
    @endforeach
</span>
