@php($recordManagementActions = trim(View::yieldContent('sideitem')))
@if(preg_match('/<(?:button|a)\b/i', preg_replace('/<!--.*?-->/s', '', $recordManagementActions)))
    @component('shared.record-management-menu', ['selectionSource' => true])
        {!! $recordManagementActions !!}
    @endcomponent
@endif
