<?php

declare(strict_types=1);

namespace KBM\Genealogy\Notification;

use TYPO3\CMS\Core\Localization\LanguageService;

/**
 * Describes occasions in the language of the recipient or backend user
 */
final readonly class OccasionTexts
{
    public const LABELS = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_notification.xlf:';

    private string $locale;

    public function __construct(private LanguageService $languageService)
    {
        $this->locale = $this->translate('locale');
    }

    public function translate(string $label, string|int ...$arguments): string
    {
        $text = $this->languageService->sL(self::LABELS . $label);

        return $arguments === [] ? $text : vsprintf($text, $arguments);
    }

    /**
     * Example: "50th birthday of Anna Muster"
     */
    public function buildTitle(Occasion $occasion): string
    {
        $number = (new \NumberFormatter($this->locale, \NumberFormatter::ORDINAL))->format($occasion->getYears());

        return $this->translate('occasion.' . $occasion->type, (string)$number, implode($this->translate('and'), $occasion->names));
    }

    /**
     * Example: "born on 7 January 1977"
     */
    public function buildOrigin(Occasion $occasion): string
    {
        return $this->translate($occasion->type === Occasion::BIRTHDAY ? 'born' : 'married', $this->formatDate($occasion->origin, false));
    }

    /**
     * Example: "In 7 days: Thursday, 7 January 2027"
     */
    public function buildDay(\DateTimeImmutable $date, \DateTimeImmutable $today): string
    {
        $days = (int)$today->diff($date)->format('%r%a');
        $label = match (true) {
            $days === 0 => $this->translate('day.today'),
            $days === 1 => $this->translate('day.tomorrow'),
            $days === -1 => $this->translate('day.yesterday'),
            $days < 0 => $this->translate('day.ago', -$days),
            default => $this->translate('day.in', $days),
        };

        return $label . ': ' . $this->formatDate($date, true);
    }

    public function formatDate(\DateTimeImmutable $date, bool $withWeekday): string
    {
        return (string)\IntlDateFormatter::create(
            $this->locale,
            $withWeekday ? \IntlDateFormatter::FULL : \IntlDateFormatter::LONG,
            \IntlDateFormatter::NONE,
            $date->getTimezone()
        )?->format($date);
    }
}
