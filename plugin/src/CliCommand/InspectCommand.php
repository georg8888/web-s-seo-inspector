<?php
declare(strict_types=1);

namespace Webs\Plugin\Console\SeoInspector\CliCommand;

defined('_JEXEC') or die;

use Joomla\Console\Command\AbstractCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Webs\Plugin\Console\SeoInspector\Audit\HtmlInspector;
use Webs\Plugin\Console\SeoInspector\Audit\InputReader;

final class InspectCommand extends AbstractCommand
{
    protected static $defaultName = 'ws:seo-inspect';

    protected function configure(): void
    {
        $this->setDescription('Inspect a saved HTML page for common SEO and technical issues.');
        $this->addArgument('html', InputArgument::REQUIRED, 'Local UTF-8 HTML file, or - for stdin.')
            ->addOption('expect-canonical', null, InputOption::VALUE_REQUIRED, 'Exact expected absolute canonical URL.')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'Output: text or json.', 'text');
    }

    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $format = (string) $input->getOption('format');
        try {
            if (!in_array($format, ['text', 'json'], true)) {
                throw new \InvalidArgumentException('Format must be text or json.');
            }
            $report = (new HtmlInspector())->inspect(
                InputReader::read((string) $input->getArgument('html')),
                $input->getOption('expect-canonical')
            );
            if ($format === 'json') {
                $output->writeln(json_encode($report, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), OutputInterface::OUTPUT_RAW);
            } else {
                foreach ($report['findings'] as $finding) {
                    $output->writeln(sprintf('[%s] %s (%d): %s', strtoupper($finding['severity']), $finding['code'], $finding['count'], $finding['message']), OutputInterface::OUTPUT_RAW);
                }
                $output->writeln(sprintf('Errors: %d | Warnings: %d | Notes: %d', ...array_values($report['summary'])), OutputInterface::OUTPUT_RAW);
            }
            return $report['summary']['error'] > 0 ? 1 : 0;
        } catch (\InvalidArgumentException $error) {
            $output->writeln($format === 'json' ? json_encode(['error' => $error->getMessage()], JSON_THROW_ON_ERROR) : $error->getMessage(), OutputInterface::OUTPUT_RAW);
            return 2;
        } catch (\Throwable) {
            $output->writeln($format === 'json' ? '{"error":"Inspection failed."}' : 'Inspection failed.', OutputInterface::OUTPUT_RAW);
            return 2;
        }
    }
}
