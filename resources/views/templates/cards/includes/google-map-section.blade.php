@php
    $googleMapsUrl = trim($business_card_details->google_maps_url ?? '');
    $mapLocationUrl = trim($business_card_details->google_maps_resolved_url ?? '') ?: $googleMapsUrl;
    $mapUrlParts = parse_url($mapLocationUrl) ?: [];
    $mapHost = strtolower($mapUrlParts['host'] ?? '');
    $mapPath = $mapUrlParts['path'] ?? '';
    $mapEmbedUrl = null;

    if ($googleMapsUrl !== '' && in_array($mapHost, ['google.com', 'www.google.com', 'maps.google.com', 'www.google.co.in'], true) && str_starts_with($mapPath, '/maps/embed')) {
        $mapEmbedUrl = $mapLocationUrl;
    } elseif ($googleMapsUrl !== '') {
        $mapQuery = null;

        if (preg_match('/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', $mapLocationUrl, $coordinates)) {
            $mapQuery = $coordinates[1] . ',' . $coordinates[2];
        } elseif (preg_match('/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/', $mapLocationUrl, $coordinates)) {
            $mapQuery = $coordinates[1] . ',' . $coordinates[2];
        } else {
            parse_str($mapUrlParts['query'] ?? '', $mapQueryParams);
            $mapQuery = $mapQueryParams['query'] ?? $mapQueryParams['q'] ?? $mapQueryParams['destination'] ?? null;

            if (!$mapQuery && preg_match('~/maps/place/([^/]+)~', $mapPath, $place)) {
                $mapQuery = urldecode($place[1]);
            }
        }

        if (!$mapQuery) {
            $addressFeature = collect($feature_details ?? [])->firstWhere('type', 'address');
            $mapQuery = trim($addressFeature->content ?? '');
        }

        if (!$mapQuery) {
            $mapQuery = collect([$business_card_details->title, $business_card_details->sub_title ?? null])
                ->filter()
                ->implode(', ');
        }

        if ($mapQuery !== '') {
            $mapEmbedUrl = 'https://www.google.com/maps?' . http_build_query([
                'q' => $mapQuery,
                'output' => 'embed',
            ]);
        }
    }

    $mapDescription = trim(html_entity_decode(strip_tags($business_card_details->description ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $mapDescriptionSnippet = function_exists('mb_substr') ? mb_substr($mapDescription, 0, 60) : substr($mapDescription, 0, 60);
@endphp

@if (
    $googleMapsUrl !== '' &&
        $mapEmbedUrl &&
        \App\Support\GoogleMapsUrlResolver::supports($googleMapsUrl) &&
        ($business_card_details->password == null || session('password_protected') == true))
    <section class="business-card-map" data-business-card-map aria-labelledby="business-card-map-heading">
        <div class="business-card-map__heading">
            <div class="business-card-map__title-wrap">
                <span class="business-card-map__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M20 10.2c0 5.2-8 11.3-8 11.3S4 15.4 4 10.2a8 8 0 1 1 16 0Z" stroke="currentColor" stroke-width="1.8" />
                        <circle cx="12" cy="10" r="2.5" stroke="currentColor" stroke-width="1.8" />
                    </svg>
                </span>
                <div>
                    <h2 id="business-card-map-heading">{{ __('Our Location') }}</h2>
                    <p>{{ __('Find us on Google Maps') }}</p>
                </div>
            </div>
            <a class="business-card-map__open" href="{{ $googleMapsUrl }}" target="_blank" rel="noopener noreferrer">
                {{ __('Open in Google Maps') }}
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M11 3h6v6m-.5-5.5-7 7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M15 11v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                </svg>
            </a>
        </div>
        <div class="business-card-map__frame">
            <iframe src="{{ $mapEmbedUrl }}"
                title="{{ __('Map showing :business location', ['business' => $business_card_details->title]) }}"
                loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen>
            </iframe>
        </div>
    </section>

    <style>
        .business-card-map {
            box-sizing: border-box;
            display: block;
            grid-column: 1 / -1;
            width: 100%;
            max-width: 100%;
            min-width: 0;
            flex: 0 0 100%;
            margin: 1.5rem 0;
            overflow: hidden;
            color: inherit;
            background: rgba(127, 127, 127, 0.07);
            border: 1px solid rgba(127, 127, 127, 0.2);
            border-radius: 1rem;
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.08);
        }

        .business-card-map__heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem 1.15rem;
        }

        .business-card-map__title-wrap {
            display: flex;
            min-width: 0;
            align-items: center;
            gap: 0.8rem;
        }

        .business-card-map__icon {
            display: grid;
            width: 2.65rem;
            height: 2.65rem;
            flex: 0 0 auto;
            place-items: center;
            color: #fff;
            background: #c9a84c;
            border-radius: 0.8rem;
        }

        .business-card-map__icon svg {
            width: 1.35rem;
            height: 1.35rem;
        }

        .business-card-map__title-wrap h2 {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.35;
        }

        .business-card-map__title-wrap p {
            margin: 0.2rem 0 0;
            font-size: 0.8rem;
            line-height: 1.4;
            opacity: 0.72;
        }

        .business-card-map__open {
            display: inline-flex;
            min-height: 2.5rem;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.55rem 0.8rem;
            color: inherit;
            font-size: 0.78rem;
            font-weight: 700;
            line-height: 1.2;
            text-decoration: none;
            border: 1px solid rgba(127, 127, 127, 0.28);
            border-radius: 999px;
            transition: background-color 150ms ease, transform 150ms ease;
        }

        .business-card-map__open:hover {
            color: inherit;
            background: rgba(127, 127, 127, 0.12);
            transform: translateY(-1px);
        }

        .business-card-map__open svg {
            width: 1rem;
            height: 1rem;
        }

        .business-card-map__frame {
            width: 100%;
            height: clamp(16rem, 50vw, 24rem);
            background: rgba(127, 127, 127, 0.12);
        }

        .business-card-map__frame iframe {
            display: block;
            width: 100%;
            height: 100%;
            border: 0;
        }

        @media (max-width: 480px) {
            .business-card-map {
                margin: 1.2rem 0;
                border-radius: 0.8rem;
            }

            .business-card-map__heading {
                align-items: flex-start;
                gap: 0.6rem;
                padding: 0.85rem;
            }

            .business-card-map__title-wrap {
                gap: 0.6rem;
            }

            .business-card-map__icon {
                width: 2.3rem;
                height: 2.3rem;
            }

            .business-card-map__title-wrap h2 {
                font-size: 0.9rem;
            }

            .business-card-map__title-wrap p {
                font-size: 0.72rem;
            }

            .business-card-map__open {
                min-height: 2.2rem;
                gap: 0.3rem;
                padding: 0.45rem 0.6rem;
                font-size: 0.68rem;
            }

            .business-card-map__frame {
                height: 16rem;
            }
        }
    </style>

    <script>
        (() => {
            const mapSection = document.querySelector('[data-business-card-map]');
            if (!mapSection) return;

            const cardTitle = @json($business_card_details->title);
            const cardSubtitle = @json($business_card_details->sub_title ?? '');
            const descriptionSnippet = @json($mapDescriptionSnippet);
            const normalize = (value) => (value || '').replace(/\s+/g, ' ').trim().toLocaleLowerCase();
            const scope = document.querySelector('.vcard-container, #content-screen, #profile, main') || document;
            const root = scope instanceof Element && scope.matches('.vcard-container')
                ? scope
                : scope.querySelector('.vcard-container') ||
                    (scope instanceof Element && scope.matches('#content-screen, #profile')
                        ? scope
                        : scope.querySelector('#content-screen, #profile')) ||
                    scope;
            const normalizedTitle = normalize(cardTitle);
            const normalizedSubtitle = normalize(cardSubtitle);
            const normalizedDescription = normalize(descriptionSnippet);
            const titleElement = [...root.querySelectorAll('h1, h2, h3, h4, h5, h6')]
                .find((element) => normalize(element.innerText) === normalizedTitle) ||
                [...root.querySelectorAll('h1, h2, h3, h4, h5, h6')]
                    .find((element) => normalize(element.innerText).includes(normalizedTitle));

            let headerBlock = null;
            if (titleElement) {
                let node = titleElement.parentElement;
                for (let depth = 0; node && node !== root && depth < 10; depth++, node = node.parentElement) {
                    const text = normalize(node.innerText);
                    const hasTitle = text.includes(normalizedTitle);
                    const hasSubtitle = normalizedSubtitle === '' || text.includes(normalizedSubtitle);
                    const hasDescription = normalizedDescription === '' || text.includes(normalizedDescription);
                    if (hasTitle && hasSubtitle && hasDescription) {
                        headerBlock = node;
                        break;
                    }
                }

                let titleSubtitleBlock = null;
                if (!headerBlock) {
                    let node = titleElement.parentElement;
                    for (let depth = 0; node && node !== root && depth < 10; depth++, node = node.parentElement) {
                        if (normalize(node.innerText).includes(normalizedTitle) &&
                            (normalizedSubtitle === '' || normalize(node.innerText).includes(normalizedSubtitle))) {
                            titleSubtitleBlock = node;
                            break;
                        }
                    }
                }

                if (!headerBlock && normalizedDescription) {
                    const descriptionElement = [...root.querySelectorAll('p, div, section')]
                        .filter((element) => normalize(element.innerText).includes(normalizedDescription))
                        .sort((left, right) => left.innerText.length - right.innerText.length)[0];
                    if (descriptionElement && (titleElement.compareDocumentPosition(descriptionElement) & Node.DOCUMENT_POSITION_FOLLOWING)) {
                        headerBlock = descriptionElement;
                    }
                }

                headerBlock = headerBlock || titleSubtitleBlock;
            }

            if (headerBlock) {
                // Some themes place the title and description in one column of a
                // split profile row. Promote the insertion point to that row so
                // the map is not constrained to the text column.
                let insertionBlock = headerBlock;
                for (let depth = 0; depth < 4; depth++) {
                    const parent = insertionBlock.parentElement;
                    if (!parent || parent === root) break;

                    const currentWidth = insertionBlock.getBoundingClientRect().width;
                    const parentWidth = parent.getBoundingClientRect().width;
                    const parentLayout = getComputedStyle(parent).display;
                    const isSplitLayout = ['flex', 'inline-flex', 'grid', 'inline-grid'].includes(parentLayout);

                    if (isSplitLayout && parentWidth > currentWidth + 48) {
                        insertionBlock = parent;
                        break;
                    }

                    if (parentWidth > currentWidth + 96 && parentWidth < currentWidth * 1.8) {
                        insertionBlock = parent;
                        continue;
                    }

                    break;
                }

                insertionBlock.insertAdjacentElement('afterend', mapSection);
            }
        })();
    </script>
@endif
