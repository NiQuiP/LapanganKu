@props(['title', 'subtitle' => null, 'settings' => false, 'overview' => false])
<!doctype html><html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }} · LapanganKu</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body @class(['dashboard', 'mobile-settings' => $settings, 'mobile-portal' => !$settings])>
@php($role = auth()->user()->role)
<x-layouts.dashboard-sidebar :$role :$settings :$overview />
<main class="dashboard-content"><x-messages /><h1>{{ $title }}</h1>@if($subtitle)<p class="muted lead">{{ $subtitle }}</p>@endif{{ $slot }}</main>
@if(!$settings)<x-mobile-nav :portal="$role" />@endif
</body></html>