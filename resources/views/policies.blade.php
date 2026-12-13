@extends('layouts.app')

@php
    $isAr = app()->getLocale() == 'ar';

    // [heading, [paragraphs]] per section, shared with the package checkout (App\Support\Policies)
    $sections = \App\Support\Policies::sections($isAr);
@endphp

@section('title', ($isAr ? 'الشروط والسياسات' : 'Terms & Policies') . ' - ' . __('Motmaena Center'))
@include('partials.breadcrumb-schema', ['items' => [[$isAr ? 'الشروط والسياسات' : 'Terms & Policies', route('policies')]]])
@section('meta_description', app()->getLocale() == 'ar' ? 'الشروط والأحكام وسياسة الإلغاء وسياسة الخصوصية لمركز مطمئنة.' : 'Terms & conditions, cancellation policy and privacy policy of Motmaena Center.')

@section('content')
<section class="py-12 sm:py-16 bg-secondary dark:bg-dark-surface border-b border-[var(--border-color)]">
    <div class="container mx-auto px-4 max-w-3xl text-center">
        <h1 class="text-2xl sm:text-4xl font-black text-gray-900 dark:text-white mb-3">{{ $isAr ? 'الشروط والسياسات' : 'Terms & Policies' }}</h1>
        <p class="text-sm text-[var(--muted-color)]">{{ $isAr ? 'آخر تحديث: ديسمبر 2026' : 'Last updated: December 2026' }}</p>
        <div class="flex flex-wrap justify-center gap-2 mt-6">
            @foreach($sections as $id => $section)
                <a href="#{{ $id }}" class="text-xs sm:text-sm font-bold px-4 py-2 rounded-full border border-primary/25 text-primary hover:bg-primary hover:text-white transition">{{ $section['title'] }}</a>
            @endforeach
        </div>
    </div>
</section>

<section class="py-10 sm:py-14 bg-white dark:bg-dark-bg">
    <div class="container mx-auto px-4 max-w-3xl space-y-12 {{ $isAr ? 'text-right' : 'text-left' }}">
        @foreach($sections as $id => $section)
        <div id="{{ $id }}" class="scroll-mt-28">
            <h2 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white mb-5 pb-3 border-b-2 border-primary/20">{{ $section['title'] }}</h2>
            <div class="space-y-5">
                @foreach($section['items'] as [$heading, $paragraphs])
                <div>
                    <h3 class="font-black text-primary mb-2">{{ $heading }}</h3>
                    @if(count($paragraphs) > 1)
                        <ul class="space-y-1.5 text-sm sm:text-[15px] leading-relaxed text-gray-700 dark:text-gray-300 list-disc {{ $isAr ? 'pr-5' : 'pl-5' }}">
                            @foreach($paragraphs as $p)<li>{{ $p }}</li>@endforeach
                        </ul>
                    @else
                        <p class="text-sm sm:text-[15px] leading-relaxed text-gray-700 dark:text-gray-300">{{ $paragraphs[0] }}</p>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>
</section>
@endsection
