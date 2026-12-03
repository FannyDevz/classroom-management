@props(['user', 'size' => 'size-9', 'text' => 'text-sm'])
@php($colors = ['bg-primary-50 text-primary-500', 'bg-[#f6ffed] text-[#389e0d]', 'bg-[#fff7e6] text-[#d46b08]', 'bg-[#f9f0ff] text-[#531dab]', 'bg-[#e6fffb] text-[#08979c]', 'bg-[#fff0f6] text-[#c41d7f]'])
@if ($user->avatarUrl())
    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" {{ $attributes->merge(['class' => "$size shrink-0 rounded-full object-cover"]) }}>
@else
    <span {{ $attributes->merge(['class' => "$size $text {$colors[$user->id % count($colors)]} grid shrink-0 place-items-center rounded-full font-semibold"]) }}>{{ $user->initials() }}</span>
@endif
