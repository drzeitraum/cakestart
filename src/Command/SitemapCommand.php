<?php
declare(strict_types=1);

namespace CakeStart\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use CakeStart\Service\SitemapService;

class SitemapCommand extends Command
{
    public static function defaultName(): string
    {
        return 'cakestart sitemap';
    }

    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return parent::buildOptionParser($parser)->setDescription('Generate the public sitemap XML files.')
            ->addOption('base-url', ['help' => 'Full public site URL, including any mount path; defaults to App.fullBaseUrl + App.base.']);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        try {
            $result = (new SitemapService())->generate($args->getOption('base-url'));
            $io->success(sprintf('Sitemap generated: %d URLs, %d XML files.', $result['urls'], $result['files']));
            return static::CODE_SUCCESS;
        } catch (\Throwable $e) {
            $io->err($e->getMessage());
            return static::CODE_ERROR;
        }
    }
}
