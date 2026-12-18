@php
    use App\Data\StatusEmbed;

    // Bump app.pages_updated.embed whenever the page's content changes; it is shown, goes into the page's dateModified
    // and the sitemap.
    $lastUpdated = \Illuminate\Support\Carbon::parse(config('app.pages_updated.embed'), config('app.display_timezone', 'Europe/London'));

    $pageUrl = $example === null ? null : route('spots.show', [$example->river->region, $example->river, $example]);
    $imageUrl = $example === null ? null : route('spots.status', [$example->river->region, $example->river, $example]);
    $riverImageUrl = $example === null ? null : route('rivers.status', [$example->river->region, $example->river]);
    $label = $example === null ? null : "{$example->name}, {$example->river->name}";
    $alt = $label === null ? null : "Storm overflow status for {$label}, from ".config('app.name');
    $versions = $example === null ? [] : [
        ['Card', 'The default: the status, where the place is, and the river level or bathing water classification.', $imageUrl, StatusEmbed::CARD_HEIGHT],
        ['Strip', 'Add ?size=strip for a short version that fits a sidebar or a list of places.', $imageUrl.'?size=strip', StatusEmbed::STRIP_HEIGHT],
        ['Dark', 'Add ?theme=dark to either for dark pages. Both together: ?theme=dark&size=strip.', $imageUrl.'?theme=dark', StatusEmbed::CARD_HEIGHT],
    ];
@endphp

<x-layouts.app :breadcrumbs="[['Home', route('home')], ['Embed a status image', route('embed')]]" :date-modified="$lastUpdated" title="Embed a live status image on your site"
               description="Free live images of storm overflow status for any river spot, beach or lake we cover, for swimming clubs and community sites. What they show and how to add one.">
    <article class="max-w-3xl">
        <p class="text-sm text-muted">Last updated <time datetime="{{ $lastUpdated->toDateString() }}">{{ $lastUpdated->format('j F Y') }}</time></p>
        <h1 class="font-display mt-1 text-3xl font-semibold tracking-tight">Embed a status image on your site</h1>

        <div class="mt-6 grid gap-8 leading-relaxed text-ink-2">
            <section class="grid gap-3">
                <p>If you run a site for a swimming club, a river group or a stretch of coast, you can show what the monitors are reporting for your own water: whether a storm overflow is discharging upstream or nearby, or has in the last 48 hours, with the time the data is from.</p>
                <p>It is an ordinary image wrapped in a link, so it works in WordPress, Squarespace, Wix, Google Sites and anywhere else that takes an image. There is no script, no account and no charge.</p>
            </section>

            <section class="grid gap-3">
                <h2 class="font-display text-lg font-semibold text-ink">How to add one</h2>
                <ol class="grid gap-2">
                    <li class="flex gap-3"><span class="font-mono text-muted">1</span><span>Find your place: a <a href="{{ route('hubs.rivers') }}" class="text-accent hover:underline">river or swimming spot</a>, a <a href="{{ route('hubs.beaches') }}" class="text-accent hover:underline">beach</a> or a <a href="{{ route('hubs.lakes') }}" class="text-accent hover:underline">lake</a>.</span></li>
                    <li class="flex gap-3"><span class="font-mono text-muted">2</span><span>On its page, choose Embed, and copy the code.</span></li>
                    <li class="flex gap-3"><span class="font-mono text-muted">3</span><span>Paste it into your page as HTML (in most editors, a "code" or "embed" block).</span></li>
                </ol>
            </section>

            @if ($example !== null)
                <section class="grid gap-4">
                    <h2 class="font-display text-lg font-semibold text-ink">What it looks like</h2>
                    <p>These are live, for <a href="{{ $pageUrl }}" class="text-accent hover:underline">{{ $label }}</a>.</p>
                    <div class="grid gap-6">
                        @foreach ($versions as [$name, $text, $url, $height])
                            <div class="grid gap-2">
                                <h3 class="text-sm font-semibold text-ink">{{ $name }}</h3>
                                <p class="text-sm">{{ $text }}</p>
                                <img src="{{ $url }}" alt="{{ $alt }}" width="{{ StatusEmbed::WIDTH }}" height="{{ $height }}" loading="lazy" class="h-auto max-w-full">
                            </div>
                        @endforeach
                        <div class="grid gap-2">
                            <h3 class="text-sm font-semibold text-ink">A whole river</h3>
                            <p class="text-sm">A river's page gives one image listing its swimming spots, source to mouth, each with its own status.</p>
                            <img src="{{ $riverImageUrl }}" alt="Storm overflow status for the {{ $example->river->name }}, from {{ config('app.name') }}" width="{{ StatusEmbed::WIDTH }}"
                                 height="{{ $exampleRiverHeight }}" loading="lazy" class="h-auto max-w-full">
                        </div>
                    </div>
                </section>
            @endif

            <section class="grid gap-3">
                <h2 class="font-display text-lg font-semibold text-ink">What it shows, and what it does not</h2>
                <p>The image repeats what the place's own page says. For a river spot that is every monitored storm overflow upstream, tributaries included; for a beach or lake, every one within 3 km. The page it links to lists each of them.</p>
                <p>It reports monitors. It never says that water is safe or clean, and you should not present it as if it does: an overflow that is not discharging says nothing about runoff, treated effluent or what was in the water yesterday.</p>
                <p>When monitors are offline, or the water company's data is more than 6 hours old, the image says so in grey, never "no spills".</p>
            </section>

            <section class="grid gap-3">
                <h2 class="font-display text-lg font-semibold text-ink">How fresh it is</h2>
                <p>The water companies publish every 15 to 20 minutes and we read their feeds every 15, so the time on the image can be half an hour or more behind the clock. The image itself follows our pages within a few minutes. Some sites and apps keep their own copy of an image for longer, so every image carries the time its data is from. If that time looks old, open the page.</p>
            </section>

            <section class="grid gap-3">
                <h2 class="font-display text-lg font-semibold text-ink">What we ask</h2>
                <p>Keep the link around the image. It is the only credit we ask for, and it is how your visitors reach the list of monitors behind the status.</p>
                <p>The image may change or stop, like the rest of the site (see the <a href="{{ route('terms') }}" class="text-accent hover:underline">terms of use</a>). If it would be more useful in another shape, or for a stretch we do not list, <a href="https://mou.me/contact" rel="noopener" class="text-accent hover:underline">tell us</a>.</p>
            </section>
        </div>
    </article>
</x-layouts.app>
