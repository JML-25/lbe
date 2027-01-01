<x-layouts.app :title="$session->name">

    <p style="margin-bottom:0.5rem;"><a href="{{ route('sessions.index') }}">← Toutes les sessions</a></p>

    @livewire('session-detail', ['session' => $session])

</x-layouts.app>
