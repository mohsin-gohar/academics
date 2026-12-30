<x-app-layout :title="$title ?? (trim($__env->yieldContent('title')) ?: 'Academics ERP')">
    @yield('content')
</x-app-layout>
