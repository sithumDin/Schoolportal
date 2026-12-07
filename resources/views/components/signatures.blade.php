@props(['roles'])
<div class="signatures">
    @foreach ($roles as $role)<div>{{ __('reports.sign_'.$role) }}</div>@endforeach
</div>
