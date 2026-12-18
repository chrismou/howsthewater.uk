{{--
    The place's status image with the code to show it on another site: an <img> wrapped in a link to this page, which
    is the credit we ask for. The alt text names the place and never its status, as it sits in the copied code and
    cannot change. The copy button and the Dark and Slim switches, which rewrite the preview and the code, stay hidden
    without JavaScript (share.ts); the code can still be selected.
    imageUrl: the place's status.svg. label: such as "Ilkley, River Wharfe". height: the image's height in pixels.
    slim: false where the image has no short form (a river's list of spots).
--}}
@props(['pageUrl', 'imageUrl', 'label', 'height' => \App\Data\StatusEmbed::CARD_HEIGHT, 'slim' => true])

@php
    $width = \App\Data\StatusEmbed::WIDTH;
    $alt = "Storm overflow status for {$label}, from ".config('app.name');
    // Attributes sit in double quotes, so apostrophes stay as typed: "How's" reads better in code people paste.
    $attribute = fn (string $value) => htmlspecialchars($value, ENT_COMPAT | ENT_HTML5);
    // share.ts fills {src} and {height} again whenever a switch changes.
    $template = '<a href="'.$attribute($pageUrl).'"><img src="{src}" alt="'.$attribute($alt).'" width="'.$width.'" height="{height}" loading="lazy"></a>';
    $snippet = strtr($template, ['{src}' => $attribute($imageUrl), '{height}' => $height]);
    $switches = array_filter(['theme=dark' => 'Dark', 'size=strip' => $slim ? 'Slim' : null]);
@endphp

<section id="embed" {{ $attributes->merge(['class' => 'mt-10 scroll-mt-24']) }}>
    <h2 class="font-display mb-3 text-lg font-semibold">Show this on your own site</h2>
    <div class="grid gap-5 rounded-lg border border-line bg-surface p-5 md:grid-cols-[auto_1fr] md:items-start">
        <img src="{{ $imageUrl }}" alt="{{ $alt }}" width="{{ $width }}" height="{{ $height }}" loading="lazy" class="h-auto max-w-full" data-embed-preview>
        <div class="min-w-0 text-sm">
            <p class="text-ink-2">
                A live image of what the monitors report for {{ $label }}, free to put on a club or community page. It updates as the data does and always carries its time.
                Posting to social media will lose the live updates - to keep them, embed it using the code below:
            </p>
            <label for="embed-code" class="mt-3 block text-xs font-semibold uppercase tracking-[0.08em] text-muted">Code to copy</label>
            <textarea id="embed-code" readonly rows="4" data-embed-code data-embed-template="{{ $template }}" data-embed-image="{{ $imageUrl }}"
                      data-embed-height="{{ $height }}" data-embed-strip-height="{{ \App\Data\StatusEmbed::STRIP_HEIGHT }}"
                      class="mt-1 block w-full rounded-md border border-line bg-surface-2 p-3 font-mono text-xs text-ink focus:outline-none focus:ring-1 focus:ring-accent">{{ $snippet }}</textarea>
            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                <button type="button" hidden data-copy-text="embed-code"
                        class="inline-flex h-11 items-center rounded-md border border-line bg-surface px-3 text-sm text-ink hover:border-muted focus:outline-none focus:ring-1 focus:ring-accent">
                    <span data-copy-text-label>Copy code</span>
                </button>
                @foreach ($switches as $option => $name)
                    <label hidden class="inline-flex h-11 cursor-pointer items-center gap-2 text-ink">
                        <input type="checkbox" role="switch" data-embed-option="{{ $option }}" class="peer sr-only">
                        <span aria-hidden="true" class="relative h-6 w-10 rounded-full border border-line bg-surface-2 transition-colors after:absolute after:left-0.5 after:top-0.5 after:size-[1.125rem] after:rounded-full after:bg-muted after:transition-transform peer-checked:border-accent peer-checked:bg-accent peer-checked:after:translate-x-4 peer-checked:after:bg-surface peer-focus-visible:ring-1 peer-focus-visible:ring-accent motion-reduce:transition-none motion-reduce:after:transition-none"></span>
                        {{ $name }}
                    </label>
                @endforeach
                <a href="{{ route('embed') }}" class="text-accent hover:underline">What the image shows</a>
            </div>
            <p class="mt-3 text-xs text-muted">Please keep the link to this page: it is the only credit we ask for, and it lets your visitors see which monitors the status comes from.</p>
        </div>
    </div>
</section>
