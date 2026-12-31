<?php

declare(strict_types=1);

namespace KBM\Genealogy\Notification;

use Psr\Log\LoggerInterface;

/**
 * Sends the emails of all subscriptions, once a day
 */
final class NotificationService
{
    /** Days without a run that are made up for */
    private const MAX_DELAY = 3;
    private const DATE_FORMAT = 'Y-m-d';

    public function __construct(
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly OccasionFinder $occasionFinder,
        private readonly NotificationMailer $mailer,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param bool $isDryRun Whether to send nothing and to forget the run
     * @return list<array{subscription:Subscription, occasions:list<Occasion>, error:string}>
     */
    public function run(\DateTimeImmutable $today, bool $isDryRun): array
    {
        $results = [];
        foreach ($this->subscriptionRepository->findActive() as $subscription) {
            if ($subscription->lastRun >= $today->format(self::DATE_FORMAT)) {
                continue;
            }
            $occasions = [];
            $error = '';
            $isClaimed = false;
            try {
                $occasions = $this->findDue($subscription, $today);
                if (!$isDryRun) {
                    // The day is saved first, so two commands at the same time do not send the email twice.
                    $isClaimed = $this->subscriptionRepository->setLastRun($subscription, $subscription->lastRun, $today->format(self::DATE_FORMAT));
                    if (!$isClaimed) {
                        continue;
                    }
                    if ($occasions !== []) {
                        $this->mailer->send($subscription, $occasions, $today);
                    }
                }
            } catch (\Throwable $exception) {
                $error = $exception->getMessage();
                $this->logger->error('Notification {uid} was not sent', ['uid' => $subscription->uid, 'exception' => $exception]);
                if ($isClaimed) {
                    // The next run tries again.
                    $this->subscriptionRepository->setLastRun($subscription, $today->format(self::DATE_FORMAT), $subscription->lastRun);
                }
            }
            $results[] = ['subscription' => $subscription, 'occasions' => $occasions, 'error' => $error];
        }

        return $results;
    }

    /**
     * @return list<Occasion>
     */
    public function findNext(Subscription $subscription, \DateTimeImmutable $today, int $days): array
    {
        return $this->occasionFinder->find($subscription, $today, $today->modify('+' . $days . ' days'));
    }

    /**
     * @return list<Occasion>
     */
    private function findDue(Subscription $subscription, \DateTimeImmutable $today): array
    {
        if ($subscription->daysBefore === []) {
            return [];
        }
        $start = $today;
        if ($subscription->lastRun !== '') {
            $start = max(new \DateTimeImmutable($subscription->lastRun . ' +1 day'), $today->modify('-' . self::MAX_DELAY . ' days'));
        }
        $dates = [];
        for ($day = $start; $day <= $today; $day = $day->modify('+1 day')) {
            foreach ($subscription->daysBefore as $daysBefore) {
                $dates[$day->modify('+' . $daysBefore . ' days')->format(self::DATE_FORMAT)] = true;
            }
        }

        return array_values(array_filter(
            $this->occasionFinder->find($subscription, new \DateTimeImmutable(min(array_keys($dates))), new \DateTimeImmutable(max(array_keys($dates)))),
            static fn (Occasion $occasion): bool => isset($dates[$occasion->date->format(self::DATE_FORMAT)])
        ));
    }
}
