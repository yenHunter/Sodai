@php
    $demoNotice = \App\Support\DemoEnvironment::notice();
    $demoCredentials = \App\Support\DemoEnvironment::credentials();
@endphp

@if ($demoNotice)
    <div class="alert alert-warning border-0 rounded-0 mb-0 py-2 px-3 small" role="status">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <span>
                <strong>{{ $demoNotice }}</strong>
                @if (! empty($showLockedMessage))
                    Deleting records, changing settings, roles or the demo account, and importing
                    CSVs are disabled here.
                @endif
            </span>

            @if ($demoCredentials['password'])
                <span>
                    Admin <code>{{ $demoCredentials['admin'] }}</code>
                    &middot; Customer <code>{{ $demoCredentials['customer'] }}</code>
                    &middot; Password <code>{{ $demoCredentials['password'] }}</code>
                </span>
            @endif
        </div>
    </div>
@endif
