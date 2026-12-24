<?php

namespace TabSwap\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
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
     * osTicket does not apply the defaults from getOptions() to a new instance (#4)
     */
    #[Test]
    public function it_creates_an_active_instance_with_the_swap_enabled(): void
    {
        $plugin = new \TabSwapPlugin();

        $this->assertTrue($plugin->enable());

        $this->assertCount(1, $plugin->instances);
        $this->assertSame('Tab Swap', $plugin->instances[0]->getName());
        $this->assertTrue($plugin->instances[0]->isEnabled());
        $this->assertTrue($plugin->instances[0]->getConfig()->get('enabled'));
    }

    #[Test]
    public function it_keeps_an_existing_instance(): void
    {
        $plugin = new \TabSwapPlugin();
        $errors = [];
        $existing = $plugin->addInstance(['name' => 'Renamed', 'isactive' => 0], $errors);
        $saved = \PluginConfig::$table;

        $this->assertTrue($plugin->enable());

        $this->assertSame([$existing], $plugin->instances);
        $this->assertFalse($existing->isEnabled());
        $this->assertFalse($existing->getConfig()->get('enabled'));
        $this->assertSame($saved, \PluginConfig::$table);
    }

    #[Test]
    public function it_offers_only_the_switch_as_option(): void
    {
        $config = new \TabSwapConfig(null);

        $this->assertSame(['enabled'], array_keys($config->getOptions()));
        // The form for a new instance shows the switch turned on
        $this->assertTrue($config->get('enabled'));
    }

    /**
     * osTicket only hides the button and still accepts the request (#8)
     */
    #[Test]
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

    #[Test]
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

    #[Test]
    public function it_passes_on_the_errors_of_osticket(): void
    {
        $plugin = new \TabSwapPlugin();

        $errors = [];
        $this->assertFalse($plugin->addInstance(['name' => ''], $errors));
        $this->assertSame(['name' => 'Name Required'], $errors);
    }

    #[Test]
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
     * osTicket returns the instance even when the update with the settings reports errors
     */
    #[Test]
    public function it_reports_errors_of_the_settings(): void
    {
        $config = new class(null) extends \TabSwapConfig {
            public function pre_save(&$config, &$errors)
            {
                $errors['err'] = 'Reason';
                return false;
            }
        };
        $plugin = new \TabSwapPlugin();
        $plugin->config_class = get_class($config);

        $this->assertSame(['err' => 'Reason'], $plugin->enable());
    }
}
