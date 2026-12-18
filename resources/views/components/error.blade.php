@props(['campo'])
@error($campo)
    <p id="error-{{ $campo }}" role="alert" class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>
@enderror
