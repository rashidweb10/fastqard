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
    <div class="prose prose-lg prose-slate max-w-none">
        {!! \Mews\Purifier\Facades\Purifier::clean($body) !!}
    </div>
</div>
