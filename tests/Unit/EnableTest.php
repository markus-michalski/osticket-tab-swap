<?php

namespace TabSwap\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Test the instance that enable() creates when the plugin is installed
 */
class EnableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        require_once __DIR__ . '/../../class.TabSwapPlugin.php';
        require_once __DIR__ . '/../../config.php';
    }

    /**
     * @test
     * osTicket does not apply the defaults from getOptions() to a new instance (#4)
     */
    public function it_creates_an_active_instance_with_the_swap_enabled(): void
    {
        $plugin = new \TabSwapPlugin();

        $this->assertTrue($plugin->enable());

        $this->assertCount(1, $plugin->instances);
        $this->assertSame('Tab Swap', $plugin->instances[0]->vars['name']);
        $this->assertSame(1, $plugin->instances[0]->vars['isactive']);
        $this->assertArrayHasKey('enabled', $plugin->instances[0]->vars);
        $this->assertSame(1, $plugin->instances[0]->vars['enabled']);
    }

    /**
     * @test
     */
    public function it_keeps_an_existing_instance(): void
    {
        $existing = new \PluginInstance(['name' => 'Renamed', 'isactive' => 0, 'enabled' => 0]);
        $plugin = new \TabSwapPlugin();
        $plugin->instances = [$existing];

        $this->assertTrue($plugin->enable());

        $this->assertSame([$existing], $plugin->instances);
    }

    /**
     * @test
     * No instance is loaded here: a value set now would belong to no instance (#7)
     */
    public function it_writes_no_config(): void
    {
        $config = $this->createMock(\PluginConfig::class);
        $config->expects($this->never())->method('set');

        $plugin = new class($config) extends \TabSwapPlugin {
            public function __construct(\PluginConfig $config)
            {
                $this->config = $config;
            }
        };

        $this->assertTrue($plugin->enable());

        // The tests have no plugins directory, where the old version tracking looked for
        // plugin.php, so it would not have reached set() here
        $this->assertFalse(method_exists($plugin, 'checkVersion'));
        $this->assertFalse(method_exists($plugin, 'performUpdate'));
    }

    /**
     * @test
     */
    public function it_offers_only_the_switch_as_option(): void
    {
        $this->assertSame(['enabled'], array_keys((new \TabSwapConfig())->getOptions()));
    }

    /**
     * @test
     * osTicket only hides the button and still accepts the request (#8)
     */
    public function it_refuses_a_second_instance(): void
    {
        $plugin = new \TabSwapPlugin();
        $plugin->enable();

        $errors = [];
        $this->assertFalse($plugin->isMultiInstance());
        $this->assertFalse($plugin->addInstance(['name' => 'Second', 'isactive' => 1], $errors));
        $this->assertArrayHasKey('err', $errors);
        $this->assertCount(1, $plugin->instances);
    }

    /**
     * @test
     */
    public function it_accepts_a_new_instance_after_the_last_one_was_deleted(): void
    {
        $plugin = new \TabSwapPlugin();
        $plugin->enable();
        $plugin->instances = [];

        $errors = [];
        $instance = $plugin->addInstance(['name' => 'Tab Swap', 'isactive' => 1], $errors);

        $this->assertInstanceOf(\PluginInstance::class, $instance);
        $this->assertSame([$instance], $plugin->instances);
        $this->assertSame([], $errors);
    }

    /**
     * @test
     */
    public function it_passes_on_the_errors_of_osticket(): void
    {
        $plugin = new \TabSwapPlugin();

        $errors = [];
        $this->assertFalse($plugin->addInstance(['name' => ''], $errors));
        $this->assertSame(['name' => 'Name Required'], $errors);
    }

    /**
     * @test
     */
    public function it_reports_that_the_instance_was_not_created(): void
    {
        $plugin = new class extends \TabSwapPlugin {
            public function getName()
            {
                return '';
            }
        };

        $this->assertSame(['name' => 'Name Required'], $plugin->enable());
    }

    /**
     * @test
     * osTicket returns the instance, but leaves it switched off
     *
     * @dataProvider updateErrors
     */
    public function it_reports_that_the_settings_were_not_saved(array $updateErrors, array $expected): void
    {
        $plugin = new \TabSwapPlugin();
        $plugin->updateWorks = false;
        $plugin->updateErrors = $updateErrors;

        $this->assertSame($expected, $plugin->enable());
    }

    public static function updateErrors(): array
    {
        return [
            'with a reason' => [['err' => 'Reason'], ['err' => 'Reason']],
            'without a reason' => [[], ['err' => 'Unable to save the plugin settings.']],
        ];
    }
}
