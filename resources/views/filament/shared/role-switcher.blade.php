@php
    $user = auth()->user();
    $current = $user->currentSwitchRole();
@endphp
<form method="POST" action="{{ route('role.switch') }}" class="liv-role-switch" title="Test account: switch the role you are viewing the portal as">
    @csrf
    <span class="liv-role-switch-tag">Test</span>
    <label for="liv-role-switch-select" class="sr-only">View portal as</label>
    <select id="liv-role-switch-select" name="role" onchange="this.form.submit()">
        @foreach (\App\Models\User::SWITCHABLE_ROLES as $key => $label)
            <option value="{{ $key }}" @selected($key === $current)>{{ $label }}</option>
        @endforeach
    </select>
    <noscript><button type="submit">Switch</button></noscript>
</form>
