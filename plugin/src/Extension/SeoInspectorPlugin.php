<?php
declare(strict_types=1);

namespace Webs\Plugin\Console\SeoInspector\Extension;

defined('_JEXEC') or die;

use Joomla\Application\ApplicationEvents;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use Webs\Plugin\Console\SeoInspector\CliCommand\InspectCommand;

final class SeoInspectorPlugin extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [ApplicationEvents::BEFORE_EXECUTE => 'registerCommands'];
    }

    public function registerCommands(): void
    {
        $this->getApplication()->addCommand(new InspectCommand());
    }
}
