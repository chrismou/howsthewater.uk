<?php

namespace App\Enums;

/**
 * Why someone is using the contact form, chosen from a list so messages can be sorted at a glance.
 */
enum ContactReason: string
{
    case Mistake = 'mistake';
    case NewPlace = 'new-place';
    case Group = 'group';
    case StatusImage = 'status-image';
    case Data = 'data';
    case Problem = 'problem';
    case Feedback = 'feedback';
    case Press = 'press';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Mistake => 'Something is wrong or out of date on a page',
            self::NewPlace => 'A river, swimming spot, beach or lake to add',
            self::Group => 'I am from a swimming club, river group or campaign',
            self::StatusImage => 'Showing the status image or the data on my site',
            self::Data => 'A question about the data or where it comes from',
            self::Problem => 'The site is not working as it should',
            self::Feedback => 'An idea or feedback about the site',
            self::Press => 'Press or research',
            self::Other => 'Something else',
        };
    }
}
