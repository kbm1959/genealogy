<?php

declare(strict_types=1);

namespace KBM\Genealogy\Command;

use KBM\Genealogy\Notification\NotificationService;
use KBM\Genealogy\Notification\OccasionTexts;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;

/**
 * Has to run once a day, for example as task "Execute console commands" of the scheduler
 */
final class NotifyCommand extends Command
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly LanguageServiceFactory $languageServiceFactory
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only show the birthdays and wedding days, send nothing')
            ->addOption('date', null, InputOption::VALUE_REQUIRED, 'Another day than today (YYYY-MM-DD), only with --dry-run');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $isDryRun = (bool)$input->getOption('dry-run');
        $date = (string)$input->getOption('date');
        if ($date !== '' && (!$isDryRun || \DateTimeImmutable::createFromFormat('!Y-m-d', $date)?->format('Y-m-d') !== $date)) {
            $io->error('The option --date needs a valid date and the option --dry-run.');
            return Command::INVALID;
        }

        // Needed to read the page TSconfig of the family trees
        Bootstrap::initializeBackendAuthentication();
        $today = new \DateTimeImmutable($date === '' ? 'today' : $date);
        $texts = new OccasionTexts($this->languageServiceFactory->create('en'));
        $hasError = false;
        foreach ($this->notificationService->run($today, $isDryRun) as $result) {
            $subscription = $result['subscription'];
            $io->writeln(sprintf('%s [%d]: %d', $subscription->title, $subscription->uid, count($result['occasions'])));
            foreach ($isDryRun ? $result['occasions'] : [] as $occasion) {
                $io->writeln('  ' . $occasion->date->format('Y-m-d') . ' ' . $texts->buildTitle($occasion));
            }
            if ($result['error'] !== '') {
                $io->error($result['error']);
                $hasError = true;
            }
        }

        return $hasError ? Command::FAILURE : Command::SUCCESS;
    }
}
