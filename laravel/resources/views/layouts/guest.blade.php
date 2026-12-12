<x-guest-layout :title="$title ?? 'Academics'">
    {{ $slot ?? '' }}
    @yield('content')
</x-guest-layout>
