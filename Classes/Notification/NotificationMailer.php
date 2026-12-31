<?php

declare(strict_types=1);

namespace KBM\Genealogy\Notification;

use Symfony\Component\Mime\Address;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Mail\FluidEmail;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class NotificationMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly LanguageServiceFactory $languageServiceFactory,
        private readonly SiteFinder $siteFinder
    ) {
    }

    /**
     * @param non-empty-list<Occasion> $occasions
     * @param string $recipient Another email address for tests
     */
    public function send(Subscription $subscription, array $occasions, \DateTimeImmutable $today, string $recipient = ''): void
    {
        $address = $recipient ?: $subscription->recipientEmail;
        if (!GeneralUtility::validEmail($address)) {
            throw new \RuntimeException(sprintf('The email address "%s" is not valid.', $address), 1798760001);
        }
        $texts = new OccasionTexts($this->languageServiceFactory->create($subscription->language));
        $days = [];
        foreach ($occasions as $occasion) {
            $days[$texts->buildDay($occasion->date, $today)][] = [
                'title' => $texts->buildTitle($occasion),
                'origin' => $texts->buildOrigin($occasion),
                'contacts' => implode(', ', $occasion->contacts),
                'link' => $this->buildLink($subscription->detailPage, $occasion->person),
            ];
        }
        $subject = $texts->buildTitle($occasions[0]);
        if (count($occasions) > 1) {
            $subject = $texts->translate('email.subject', $subject, count($occasions) - 1);
        }

        $this->mailer->send(
            GeneralUtility::makeInstance(FluidEmail::class)
                ->to(new Address($address, $recipient === '' ? $subscription->recipientName : ''))
                ->subject($recipient === '' ? $subject : $texts->translate('email.test', $subject))
                ->setTemplate('GenealogyNotification')
                ->assignMultiple([
                    'greeting' => $subscription->recipientName === '' ? $texts->translate('email.greeting') : $texts->translate('email.greeting.name', $subscription->recipientName),
                    'days' => $days,
                    'linkText' => $texts->translate('email.link'),
                    'footer' => $texts->translate('email.footer', $subscription->title),
                    'language' => $subscription->language,
                ])
        );
    }

    /**
     * Returns an empty text without a page, or if the site has no host name: emails need complete addresses.
     */
    private function buildLink(int $page, int $person): string
    {
        if ($page === 0) {
            return '';
        }
        try {
            $uri = $this->siteFinder->getSiteByPageId($page)->getRouter()->generateUri($page, [
                'tx_genealogy_topicindex' => ['action' => 'show', 'controller' => 'Person', 'person' => $person],
            ]);
        } catch (\Exception) {
            return '';
        }

        return $uri->getHost() === '' ? '' : (string)$uri;
    }
}
