@props([
    'title' => config('examvision.app_display_name', 'ExamVision'),
])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="reverb-app-key" content="{{ config('broadcasting.connections.reverb.key') }}">
    <title>{{ $title }} — {{ config('examvision.app_display_name', 'ExamVision') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-[#f6f7f9] text-slate-800">
    {{ $slot }}
    @livewireScripts
</body>
</html>
