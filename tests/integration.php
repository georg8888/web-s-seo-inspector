<?php
declare(strict_types=1);

if (!isset($argv[1])) {
    throw new InvalidArgumentException('Specify a Joomla 6 installation or unpacked official full package.');
}
$cms = rtrim($argv[1], '/');
define('_JEXEC', 1);
require $cms . '/libraries/vendor/autoload.php';
spl_autoload_register(static function (string $name): void {
    $prefix = 'Webs\\Plugin\\Console\\SeoInspector\\';
    if (str_starts_with($name, $prefix)) {
        require dirname(__DIR__) . '/plugin/src/' . str_replace('\\', '/', substr($name, strlen($prefix))) . '.php';
    }
});
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Webs\Plugin\Console\SeoInspector\CliCommand\InspectCommand;

$base = dirname(__DIR__);
foreach ([
    [['html' => "$base/examples/healthy.html", '--format' => 'json'], 0, 'summary'],
    [['html' => "$base/examples/issues.html", '--format' => 'json'], 1, 'summary'],
    [['html' => 'php://filter', '--format' => 'json'], 2, 'error'],
    [['html' => "$base/examples/healthy.html", '--expect-canonical' => 'https://example.org/other', '--format' => 'json'], 1, 'summary'],
    [['html' => "$base/examples/healthy.html"], 0, null],
] as [$params, $exit, $key]) {
    $command = new InspectCommand();
    $output = new BufferedOutput();
    $actual = $command->execute(new ArrayInput($params), $output);
    $body = $output->fetch();
    if ($actual !== $exit || $command->getName() !== 'ws:seo-inspect' || ($key !== null && !array_key_exists($key, json_decode($body, true, 512, JSON_THROW_ON_ERROR)))) {
        throw new RuntimeException("Command integration failed: $actual; $body");
    }
    if ($key === null && !str_contains($body, 'Errors: 0 | Warnings: 0 | Notes: 0')) {
        throw new RuntimeException('Text summary missing.');
    }
    echo "PASS Joomla console command, exit $exit\n";
}

// Exercise the actual Joomla CMS service-provider and dispatcher without a
// database, using a synthetic plugin registry entry solely in this test.
require $cms . '/includes/defines.php';
define('JVERSION', (new Joomla\CMS\Version())->getShortVersion());
$dispatcher = new Joomla\Event\Dispatcher();
$container = new Joomla\DI\Container();
$app = new class(
    new Joomla\Registry\Registry(),
    $dispatcher,
    $container,
    new Joomla\CMS\Language\Language('en-GB'),
    new ArrayInput([]),
    new BufferedOutput()
) extends Joomla\CMS\Application\ConsoleApplication {
    protected function getDefaultCommands(): array { return []; }
};
Joomla\CMS\Factory::$application = $app;
$registry = new ReflectionProperty(Joomla\CMS\Plugin\PluginHelper::class, 'plugins');
$registry->setValue(null, [(object) ['type' => 'console', 'name' => 'seoinspector', 'params' => '{}']]);
$service = require $base . '/plugin/services/provider.php';
$service->register($container);
$plugin = $container->get(Joomla\CMS\Extension\PluginInterface::class);
$dispatcher->addSubscriber($plugin);
$dispatcher->dispatch(Joomla\Application\ApplicationEvents::BEFORE_EXECUTE);
if (!$app->hasCommand('ws:seo-inspect') || !$app->getCommand('ws:seo-inspect') instanceof InspectCommand) {
    throw new RuntimeException('Plugin registration failed.');
}
echo "PASS Joomla CMS service provider, subscriber and registered console command\n";
