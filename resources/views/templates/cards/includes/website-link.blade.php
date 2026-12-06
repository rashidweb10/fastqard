@php
    $websiteUrl = trim($business_card_details->web_url ?? '');
    $websiteScheme = strtolower((string) (parse_url($websiteUrl, PHP_URL_SCHEME) ?: ''));
@endphp

@if (
    $websiteUrl !== '' &&
        in_array($websiteScheme, ['http', 'https'], true) &&
        ($business_card_details->password == null || session('password_protected') == true))
    <a class="fastqard-website-link" data-business-card-website href="{{ $websiteUrl }}" target="_blank"
        rel="noopener noreferrer" aria-label="{{ __('Visit Website') }}">
        <svg class="fastqard-website-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.7" />
            <path d="M3.5 12h17M12 3c2.2 2.4 3.2 5.4 3.2 9s-1 6.6-3.2 9c-2.2-2.4-3.2-5.4-3.2-9S9.8 5.4 12 3Z"
                stroke="currentColor" stroke-width="1.5" />
        </svg>
        <span>{{ __('Visit Website') }}</span>
        <svg class="fastqard-website-external" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="M11 3h6v6m-.5-5.5-7 7" stroke="currentColor" stroke-width="1.7"
                stroke-linecap="round" stroke-linejoin="round" />
            <path d="M15 11v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h4"
                stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
        </svg>
    </a>

    <style>
        .fastqard-website-link {
            position: absolute;
            z-index: 60;
            top: 16px;
            left: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            max-width: calc(100% - 7.5rem);
            min-height: 2.65rem;
            padding: 0.6rem 0.85rem;
            overflow: hidden;
            color: #18212d !important;
            background: rgba(255, 255, 255, 0.96);
            border: 1px solid rgba(15, 23, 42, 0.12);
            border-radius: 999px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
            font-size: 0.8rem;
            font-weight: 700;
            line-height: 1;
            text-decoration: none !important;
            white-space: nowrap;
            transition: transform 150ms ease, box-shadow 150ms ease, background-color 150ms ease;
        }

        .fastqard-website-link:hover {
            color: #111827 !important;
            background: #fff;
            box-shadow: 0 7px 20px rgba(0, 0, 0, 0.24);
            transform: translateY(-1px);
        }

        .fastqard-website-link:focus-visible {
            outline: 3px solid #f5b51b;
            outline-offset: 3px;
        }

        .fastqard-website-icon {
            width: 1.1rem;
            height: 1.1rem;
            flex: 0 0 auto;
        }

        .fastqard-website-external {
            width: 0.9rem;
            height: 0.9rem;
            flex: 0 0 auto;
            opacity: 0.68;
        }

        /* Keep the language control opposite the website link in RTL layouts. */
        [dir="rtl"] .business-card-language-switcher,
        [dir="rtl"] #langSwitcherContainer,
        [dir="rtl"] .custom-lang-switcher {
            right: 16px !important;
            left: auto !important;
        }

        @media (max-width: 380px) {
            .fastqard-website-link {
                top: 12px;
                left: 12px;
                gap: 0.4rem;
                min-height: 2.4rem;
                padding: 0.5rem 0.7rem;
                font-size: 0.74rem;
            }
        }
    </style>

    <script>
        (() => {
            const websiteLink = document.querySelector('[data-business-card-website]');
            if (!websiteLink) return;

            const languageSwitcher = document.querySelector('#langSwitcherContainer');
            let cardRoot = languageSwitcher?.offsetParent;

            if (!cardRoot || cardRoot === document.body || cardRoot === document.documentElement) {
                cardRoot = document.querySelector('.vcard-container') ||
                    document.querySelector('#profile [class*="max-w-"]') ||
                    document.querySelector('#profile > div') ||
                    document.querySelector('#content-screen') ||
                    document.querySelector('main [class*="max-w-"]') ||
                    document.querySelector('main') ||
                    document.querySelector('[class*="max-w-"]');
            }

            if (!cardRoot) return;

            const position = window.getComputedStyle(cardRoot).position;
            if (position === 'static') cardRoot.style.position = 'relative';
            cardRoot.prepend(websiteLink);
        })();
    </script>
@endif
