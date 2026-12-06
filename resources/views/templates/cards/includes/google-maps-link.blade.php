@php
    $googleMapsUrl = trim($business_card_details->google_maps_url ?? '');
    $googleMapsParts = parse_url($googleMapsUrl) ?: [];
    $googleMapsHost = strtolower($googleMapsParts['host'] ?? '');
    $googleMapsPath = $googleMapsParts['path'] ?? '';
    $mapEmbedUrl = null;

    if (
        strtolower($googleMapsParts['scheme'] ?? '') === 'https' &&
        in_array($googleMapsHost, ['google.com', 'www.google.com', 'maps.google.com', 'www.google.co.in'], true) &&
        str_starts_with($googleMapsPath, '/maps/embed')
    ) {
        $mapEmbedUrl = $googleMapsUrl;
    } elseif ($googleMapsUrl !== '') {
        $mapQuery = null;

        if (preg_match('/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', $googleMapsUrl, $coordinates)) {
            $mapQuery = $coordinates[1] . ',' . $coordinates[2];
        } elseif (preg_match('/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/', $googleMapsUrl, $coordinates)) {
            $mapQuery = $coordinates[1] . ',' . $coordinates[2];
        } else {
            parse_str($googleMapsParts['query'] ?? '', $googleMapsQueryParams);
            $mapQuery = $googleMapsQueryParams['query'] ?? $googleMapsQueryParams['q'] ?? null;

            if (!$mapQuery && preg_match('~/maps/place/([^/]+)~', $googleMapsPath, $place)) {
                $mapQuery = urldecode($place[1]);
            }
        }

        if (!$mapQuery) {
            $addressFeature = collect($feature_details ?? [])->firstWhere('type', 'address');
            $mapQuery = trim($addressFeature->content ?? '');
            if ($mapQuery === '') {
                $mapQuery = collect([$business_card_details->title, $business_card_details->sub_title ?? null])
                    ->filter()
                    ->implode(', ');
            }
        }

        if ($mapQuery !== '') {
            $mapEmbedUrl = 'https://www.google.com/maps?' . http_build_query([
                'q' => $mapQuery,
                'output' => 'embed',
            ]);
        }
    }

    $socialLinksTitle = isset($feature_details[0])
        ? __($feature_details[0]->title)
        : __('Social Links');
@endphp

@if ($googleMapsUrl !== '' && $mapEmbedUrl)
    <section class="fastqard-map-section" data-google-maps-section aria-labelledby="business-card-map-title">
        <div class="fastqard-map-heading">
            <div class="fastqard-map-heading-icon" aria-hidden="true">
                <i class="fas fa-map-marker-alt"></i>
            </div>
            <div class="fastqard-map-heading-copy">
                <h2 id="business-card-map-title">{{ __('Our Location') }}</h2>
                <p>{{ __('Find us on Google Maps') }}</p>
            </div>
            <a class="fastqard-map-open" href="{{ $googleMapsUrl }}" target="_blank" rel="noopener noreferrer">
                <span>{{ __('Open map') }}</span>
                <i class="fas fa-external-link-alt" aria-hidden="true"></i>
            </a>
        </div>

        <div class="fastqard-map-frame">
            <iframe
                src="{{ $mapEmbedUrl }}"
                title="{{ __('Map showing :business location', ['business' => $business_card_details->title]) }}"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen>
            </iframe>
        </div>
    </section>

    <style>
        .fastqard-map-section {
            box-sizing: border-box;
            grid-column: 1 / -1;
            width: calc(100% - 2rem);
            max-width: 72rem;
            min-width: 0;
            margin: 1.5rem auto;
            overflow: hidden;
            color: inherit;
            background: rgba(127, 127, 127, 0.08);
            border: 1px solid rgba(127, 127, 127, 0.22);
            border-radius: 1rem;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.08);
        }

        .fastqard-map-heading {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding: 1rem 1.15rem;
        }

        .fastqard-map-heading-icon {
            display: grid;
            width: 2.75rem;
            height: 2.75rem;
            flex: 0 0 auto;
            place-items: center;
            color: #fff;
            background: #c79a32;
            border-radius: 0.8rem;
        }

        .fastqard-map-heading-copy {
            min-width: 0;
            flex: 1;
        }

        .fastqard-map-heading-copy h2 {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.35;
        }

        .fastqard-map-heading-copy p {
            margin: 0.2rem 0 0;
            font-size: 0.8rem;
            opacity: 0.72;
        }

        .fastqard-map-open {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            flex: 0 0 auto;
            padding: 0.65rem 0.85rem;
            color: inherit;
            font-size: 0.8rem;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid rgba(127, 127, 127, 0.28);
            border-radius: 999px;
            transition: background-color 150ms ease, transform 150ms ease;
        }

        .fastqard-map-open:hover {
            background: rgba(127, 127, 127, 0.12);
            transform: translateY(-1px);
        }

        .fastqard-map-frame {
            width: 100%;
            height: clamp(15rem, 38vw, 23rem);
            background: rgba(127, 127, 127, 0.12);
        }

        .fastqard-map-frame iframe {
            display: block;
            width: 100%;
            height: 100%;
            border: 0;
        }

        @media (max-width: 480px) {
            .fastqard-map-section {
                width: calc(100% - 1.25rem);
                margin: 1.15rem auto;
                border-radius: 0.8rem;
            }

            .fastqard-map-heading {
                gap: 0.65rem;
                padding: 0.85rem;
            }

            .fastqard-map-heading-icon {
                width: 2.4rem;
                height: 2.4rem;
            }

            .fastqard-map-open {
                padding: 0.58rem 0.68rem;
                font-size: 0.72rem;
            }

            .fastqard-map-frame {
                height: 16rem;
            }
        }
    </style>

    <script>
        (() => {
            const mapSection = document.querySelector('[data-google-maps-section]');
            if (!mapSection) return;

            const socialLinksTitle = @json($socialLinksTitle);
            const normalizedTitle = (value) => value.trim().replace(/\s+/g, ' ').toLocaleLowerCase();
            const expectedTitles = new Set([
                normalizedTitle(socialLinksTitle),
                normalizedTitle(@json(__('Social Links'))),
            ]);
            const headings = [...document.querySelectorAll('h1, h2, h3, h4, h5, h6')];
            const socialHeading = headings.find((heading) => expectedTitles.has(normalizedTitle(heading.innerText)));
            const socialSection = socialHeading?.closest('.sl-divider, .ribbon-1') ?? socialHeading?.parentElement;

            if (socialSection) {
                socialSection.insertAdjacentElement('beforebegin', mapSection);
                return;
            }

            const profile = document.querySelector('#profile, main') || document.body;
            const firstFeatureList = profile.querySelector('ul');
            if (firstFeatureList) {
                const featureGrid = firstFeatureList.parentElement.closest('.grid');
                (featureGrid ?? firstFeatureList).insertAdjacentElement('beforebegin', mapSection);
                return;
            }

            const firstSection = profile.querySelector('section');
            if (firstSection) firstSection.insertAdjacentElement('beforebegin', mapSection);
        })();
    </script>
@endif
