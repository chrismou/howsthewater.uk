{{--
    A place's status as an SVG image for other sites to show (StatusEmbed). Three layouts: a strip (name, status,
    time), a card (adds where it is and up to two facts) and a river (its swimming spots, a row each). Drawn in the
    site's own colours, light or dark, with system fonts, as an SVG inside an <img> cannot load a web font: long
    names are cut by length because text cannot be measured here. The status band spans the image so no width has
    to be guessed from its words.
--}}
@php
    use App\Data\StatusEmbed;
    use Illuminate\Support\Str;

    $palette = $dark
        ? ['surface' => '#16262f', 'line' => '#2e4350', 'ink' => '#e6ecf0', 'ink2' => '#b9c6ce', 'muted' => '#9fb0bb', 'accent' => '#7fb6dd', 'rule' => '#223440']
        : ['surface' => '#fffdf8', 'line' => '#ded8cb', 'ink' => '#1b2a33', 'ink2' => '#3a464f', 'muted' => '#5b6670', 'accent' => '#1f5f8b', 'rule' => '#eee9df'];

    // Band background, band text and ring, and the dot, by tone: the pills' colours on the pages.
    $tones = $dark
        ? [
            'red' => ['#3a1a12', '#f7b9a3', '#7a3a24', '#f28b7d'],
            'amber' => ['#3a2a10', '#f3cc7a', '#7a5a24', '#e0a94a'],
            'green' => ['#12301f', '#9ed8b0', '#2e6a45', '#5fbf85'],
            'grey' => ['#223440', '#b9c6ce', '#3b4f5b', '#6b7a85'],
        ]
        : [
            'red' => ['#fbe3da', '#8a2e0c', '#f0b79f', '#b4231f'],
            'amber' => ['#fbebd1', '#7a4a08', '#efcb8e', '#d4911f'],
            'green' => ['#ddefe2', '#1f5a36', '#a9d3b6', '#2f8a55'],
            'grey' => ['#ece8df', '#5b6670', '#d6d0c4', '#9aa3aa'],
        ];
    [$bandFill, $bandText, $bandRing, $bandDot] = $tones[$embed->tone] ?? $tones['grey'];

    $width = StatusEmbed::WIDTH;
    $height = match ($layout) {
        'strip' => StatusEmbed::STRIP_HEIGHT,
        'river' => StatusEmbed::riverHeight(count($embed->rows) + $embed->moreRows),
        default => StatusEmbed::CARD_HEIGHT,
    };
    $bandTop = $layout === 'card' ? 58 : 40;
    $footer = $height - 12;
    $asOf = $embed->asOfLabel();
    // The site's own address, never the request's Host, as the image is cached and shown elsewhere.
    $host = parse_url((string) config('app.url'), PHP_URL_HOST);
    // Names come from the companies' feeds and the registers: a control character would make the whole SVG unreadable.
    $text = fn (string $value, int $limit = PHP_INT_MAX): string => Str::limit(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '', $limit, '...');
@endphp
<svg xmlns="http://www.w3.org/2000/svg" width="{{ $width }}" height="{{ $height }}" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ $text($embed->description()) }}" font-family="system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif">
    <title>{{ $text($embed->description()) }}</title>
    <rect x="0.5" y="0.5" width="{{ $width - 1 }}" height="{{ $height - 1 }}" rx="10" fill="{{ $palette['surface'] }}" stroke="{{ $palette['line'] }}"/>
    <text x="16" y="28" font-size="15" font-weight="600" fill="{{ $palette['ink'] }}">{{ $text($layout === 'card' ? $embed->name : $embed->title, 34) }}</text>
@if ($layout === 'card')
    <text x="16" y="46" font-size="12" fill="{{ $palette['muted'] }}">{{ $text($embed->context, 52) }}</text>
@endif
    <rect x="12.5" y="{{ $bandTop + 0.5 }}" width="{{ $width - 25 }}" height="27" rx="13.5" fill="{{ $bandFill }}" stroke="{{ $bandRing }}"/>
    <circle cx="28" cy="{{ $bandTop + 14 }}" r="4" fill="{{ $bandDot }}"/>
    <text x="40" y="{{ $bandTop + 18.5 }}" font-size="12.5" font-weight="600" fill="{{ $bandText }}">{{ $text($embed->status) }}</text>
@if ($layout === 'card')
@foreach (array_slice($embed->details, 0, 2) as $index => $detail)
    <text x="16" y="{{ 106 + $index * 18 }}" font-size="12" fill="{{ $palette['ink2'] }}">{{ $text($detail, 54) }}</text>
@endforeach
@endif
@if ($layout === 'river')
@foreach ($embed->rows as $index => $row)
    <circle cx="22" cy="{{ 84 + $index * 20 }}" r="3.5" fill="{{ ($tones[$row['tone']] ?? $tones['grey'])[3] }}"/>
    <text x="34" y="{{ 88 + $index * 20 }}" font-size="12" fill="{{ $palette['ink'] }}">{{ $text($row['name'], 20) }}</text>
    <text x="{{ $width - 16 }}" y="{{ 88 + $index * 20 }}" font-size="11.5" text-anchor="end" fill="{{ $palette['muted'] }}">{{ $text($row['status']) }}</text>
@endforeach
@if ($embed->moreRows > 0)
    <text x="34" y="{{ 88 + count($embed->rows) * 20 }}" font-size="11.5" fill="{{ $palette['muted'] }}">and {{ $embed->moreRows }} more swimming {{ Str::plural('spot', $embed->moreRows) }}</text>
@endif
@endif
@if ($layout !== 'strip')
    <line x1="16" y1="{{ $footer - 16.5 }}" x2="{{ $width - 16 }}" y2="{{ $footer - 16.5 }}" stroke="{{ $palette['rule'] }}"/>
@endif
    <text x="16" y="{{ $footer }}" font-size="10.5" fill="{{ $palette['muted'] }}">{{ $asOf === null ? 'As monitors report' : "As of {$asOf}" }}</text>
    <text x="{{ $width - 16 }}" y="{{ $footer }}" font-size="10.5" font-weight="600" text-anchor="end" fill="{{ $palette['accent'] }}">{{ $host }}</text>
</svg>
