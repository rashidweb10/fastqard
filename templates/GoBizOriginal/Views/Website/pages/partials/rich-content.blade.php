@php
    $pageRows = collect($pageRows);
    $nameRow = $pageRows->firstWhere('section_title', $headerKeys[0]) ?? $pageRows->first();
    $subtitleRow = $pageRows->firstWhere('section_title', $headerKeys[1]) ?? $pageRows->values()->get(1);
    $richContent = $pageRows->firstWhere('section_title', 'rich_content');
    $pageName = $nameRow ? (string) $nameRow->section_content : '';
    $pageSubtitle = $subtitleRow ? (string) $subtitleRow->section_content : '';
    $body = $richContent ? (string) $richContent->section_content : '';
    $legacyRichContent = $richContent && $pageRows->first()->id === $richContent->id;

    if ($legacyRichContent) {
        if ($nameRow->section_title !== $headerKeys[0]) {
            $pageName = '';
            if (preg_match('/^\s*<h1\b[^>]*>(.*?)<\/h1>/is', $body, $matches)) {
                $pageName = trim(html_entity_decode(strip_tags($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
        }

        if ($subtitleRow->section_title !== $headerKeys[1]) {
            if (preg_match('/^\s*<h1\b[^>]*>.*?<\/h1>\s*<p\b[^>]*>(.*?)<\/p>/is', $body, $matches)) {
                $pageSubtitle = trim(html_entity_decode(strip_tags($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            } else {
                $pageSubtitle = '';
            }
        }

        $body = preg_replace('/^\s*<h1\b[^>]*>.*?<\/h1>\s*/is', '', $body, 1) ?? $body;
        $body = preg_replace('/^\s*<p\b[^>]*>.*?<\/p>\s*/is', '', $body, 1) ?? $body;
    }
@endphp

<div class="container mx-auto px-4">
    @if ($pageName !== '')
        <div class="max-w-full mx-auto mb-12 text-center">
            <h1 class="mb-4 font-heading font-semibold text-5xl sm:text-6xl text-gray-900 break-words">
                {{ __($pageName) }}</h1>
            @if ($pageSubtitle !== '')
                <p class="text-lg text-gray-600">{{ __($pageSubtitle) }}</p>
            @endif
        </div>
    @endif
    @if (!empty($contentTitle) || !empty($imageUrl))
        <div class="{{ !empty($imageUrl) ? 'grid items-center gap-6 lg:grid-cols-2' : '' }}">
            <div>
                @if (!empty($contentTitle))
                    <h2 class="mb-5 font-heading text-3xl font-semibold text-gray-900 break-words">{{ __($contentTitle) }}</h2>
                @endif
                <div class="prose prose-lg prose-slate max-w-none">
                    {!! \Mews\Purifier\Facades\Purifier::clean($body) !!}
                </div>
            </div>
            @if (!empty($imageUrl))
                <div class="overflow-hidden rounded-2xl">
                    <img src="{{ $imageUrl }}" alt="{{ $contentTitle ?: $pageName }}" class="h-full max-h-[560px] min-h-[280px] w-full rounded-2xl object-cover" loading="lazy">
                </div>
            @endif
        </div>
    @else
        <div class="prose prose-lg prose-slate max-w-none">
            {!! \Mews\Purifier\Facades\Purifier::clean($body) !!}
        </div>
    @endif
</div>
