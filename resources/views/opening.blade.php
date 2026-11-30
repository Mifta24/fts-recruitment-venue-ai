<!DOCTYPE html>
<html lang="{{ $locale === 'zh' ? 'zh-TW' : str_replace('_', '-', $locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FTS Recruitment Venue AI</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="stage-page antialiased">
    <main class="stage stage-opening" data-phase="01">
        <div class="stage-loader" data-stage-loader role="status">
            <span class="pipeline-wipe pipeline-wipe-left" aria-hidden="true"></span>
            <span class="pipeline-wipe pipeline-wipe-right" aria-hidden="true"></span>
            <span class="stage-loader-phase" aria-hidden="true">01</span>
            <p>{{ $opening['loading'] }}</p>
        </div>
        <img src="{{ $openingImage }}" alt="" class="stage-image" fetchpriority="high">
        <div class="stage-shade"></div>

        <header class="stage-header">
            <span class="stage-brand">
                <x-venue-mark />
                <span class="stage-brand-name">FTS Recruitment Venue AI</span>
            </span>
            <div class="stage-tools">
                <x-sound-toggle :on="$opening['sound_on']" :off="$opening['sound_off']" />
                <nav aria-label="Language" class="stage-lang">
                    @foreach ($supportedLocales as $code)
                        <a href="?lang={{ $code }}" lang="{{ $code }}" aria-label="{{ ['id' => 'Bahasa Indonesia', 'en' => 'English', 'ja' => '日本語', 'th' => 'ไทย', 'zh' => '繁體中文'][$code] }}" @if($code === $locale) aria-current="true" @endif>{{ $code }}</a>
                    @endforeach
                </nav>
            </div>
        </header>

        <section class="opening-panel" aria-labelledby="opening-title">
            <p class="hub-eyebrow">{{ $opening['eyebrow'] }}</p>
            <h1 id="opening-title">{{ $opening['welcome'] }} <em>{{ $opening['welcome_em'] }}</em></h1>
            <p class="opening-tagline">{{ $opening['tagline'] }}</p>

            <div class="opening-enter">
                @forelse ($venues as $venue)
                    <a href="{{ route('venue.show', ['venueSlug' => $venue->slug, 'lang' => $locale]) }}" class="opening-button" data-stage-exit>
                        <span class="pipeline-key" aria-hidden="true">01</span>
                        <span>{{ str_replace(':name', $venue->name, $opening['enter']) }}</span>
                        <span aria-hidden="true">→</span>
                    </a>
                @empty
                    <p class="opening-empty">{{ $opening['empty'] }}</p>
                @endforelse
            </div>
        </section>

        @if ($venues->count() === 1)
            @php
                $venueSlug = $venues->first()->slug;
                $openingLinks = [
                    'spaces' => route('venue.spaces', ['venueSlug' => $venueSlug, 'lang' => $locale]),
                    'facilities' => route('venue.facilities', ['venueSlug' => $venueSlug, 'lang' => $locale]),
                    'reservation' => route('venue.reservation', ['venueSlug' => $venueSlug, 'lang' => $locale]),
                    'staff' => route('venue.staff', ['venueSlug' => $venueSlug, 'lang' => $locale]),
                ];
            @endphp
            {{-- The hiring pipeline, step by step, as a quick-jump board. --}}
            <aside class="opening-directory" aria-label="{{ $opening['directory'] }}">
                <p class="opening-directory-title">{{ $opening['directory'] }}</p>
                <ul class="opening-links">
                    @foreach ($openingLinks as $key => $href)
                        <li><a data-stage-exit href="{{ $href }}"><span class="opening-links-phase">{{ $phases[$key] }}</span><span>{{ $opening[$key] }}</span><span aria-hidden="true">→</span></a></li>
                    @endforeach
                </ul>
            </aside>
        @endif
    </main>
</body>
</html>
