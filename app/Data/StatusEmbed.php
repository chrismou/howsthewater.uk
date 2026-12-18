<?php

namespace App\Data;

use Illuminate\Support\Carbon;

/**
 * What a place's status image says, for other sites to show beside a link to its page: the overflow state in the
 * page's own words and colour, a few facts under it, and when the data is from. A report of what monitors say,
 * never a statement that the water is safe or clean.
 */
final readonly class StatusEmbed
{
    public const WIDTH = 360;

    public const STRIP_HEIGHT = 96;

    public const CARD_HEIGHT = 164;

    /**
     * The most swimming spots a river's image lists before saying how many more there are.
     */
    public const MAX_ROWS = 8;

    /**
     * @param  string  $name  Such as "Ilkley"
     * @param  string  $context  Where it is, such as "River Wharfe, Yorkshire"
     * @param  string  $title  The name with its river, for the strip, such as "Ilkley, River Wharfe"
     * @param  string  $tone  The status colour: red, amber, green or grey (SpillRecency::tone())
     * @param  list<string>  $details  Up to two lines under the status on the card
     * @param  list<array{name: string, status: string, tone: string}>  $rows  A river's swimming spots, source to mouth
     * @param  int  $moreRows  How many of the river's spots the rows leave out
     * @param  Carbon|null  $asOf  When the data behind the status is from
     */
    public function __construct(
        public string $name,
        public string $context,
        public string $title,
        public string $status,
        public string $tone,
        public array $details = [],
        public array $rows = [],
        public int $moreRows = 0,
        public ?Carbon $asOf = null,
    ) {
    }

    /**
     * How tall a river's image is with this many swimming spots, so the snippet a page offers matches the image.
     */
    public static function riverHeight(int $spotCount): int
    {
        $rows = min($spotCount, self::MAX_ROWS) + ($spotCount > self::MAX_ROWS ? 1 : 0);

        return 106 + $rows * 20;
    }

    /**
     * The time on the image, in UK local time, such as "14:15, 17 Dec".
     */
    public function asOfLabel(): ?string
    {
        return $this->asOf?->copy()->timezone((string) config('app.display_timezone', 'Europe/London'))->format('H:i, j M');
    }

    /**
     * The whole image in one sentence, for screen readers and anywhere the image cannot be drawn.
     */
    public function description(): string
    {
        return collect([$this->title.': '.$this->status, ...$this->details])
            ->when($this->asOfLabel() !== null, fn ($lines) => $lines->push('As of '.$this->asOfLabel()))
            ->join('. ').'.';
    }
}
