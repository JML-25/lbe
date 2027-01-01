<x-layouts.app title="Révision">

    <h1 class="page-title">Révision</h1>

    @livewire('card-review', ['session' => request()->integer('session') ?: null])

</x-layouts.app>
