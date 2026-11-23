@foreach (['success' => 'success', 'warning' => 'warning', 'error' => 'error', 'status' => 'info'] as $key => $type)
    @if (session()->has($key))
        <x-ui.alert :type="$type" class="mb-4">{{ session($key) }}</x-ui.alert>
    @endif
@endforeach
