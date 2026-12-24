<?php

namespace TabSwap\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Test Plugin Bootstrap Process
 */
class PluginBootstrapTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Reset Signal handlers before each test
        \Signal::reset();

        // Include plugin files
        require_once __DIR__ . '/../../class.TabSwapPlugin.php';
        require_once __DIR__ . '/../../config.php';
    }

    #[Test]
    public function it_registers_object_view_signal_when_enabled(): void
    {
        $plugin = $this->pluginWithInstance(['isactive' => 1, 'enabled' => 1]);
        $saved = \PluginConfig::$table;

        (new \PluginManager())->bootstrap($plugin);

        $this->assertTrue(\Signal::hasHandler('object.view'));
        // Every request runs bootstrap(), so it must not write to the database
        $this->assertSame($saved, \PluginConfig::$table);
    }

    /**
     * The saved value counts, not the default of the option
     */
    #[Test]
    public function it_does_not_register_signal_when_disabled(): void
    {
        $plugin = $this->pluginWithInstance(['isactive' => 1]);

        (new \PluginManager())->bootstrap($plugin);

        $this->assertFalse(\Signal::hasHandler('object.view'));
    }

    #[Test]
    public function it_does_not_register_signal_for_an_inactive_instance(): void
    {
        $plugin = $this->pluginWithInstance(['isactive' => 0, 'enabled' => 1]);

        (new \PluginManager())->bootstrap($plugin);

        $this->assertFalse(\Signal::hasHandler('object.view'));
    }

    private function pluginWithInstance(array $vars): \TabSwapPlugin
    {
        $plugin = new \TabSwapPlugin();
        $errors = [];
        $plugin->addInstance(['name' => 'Tab Swap'] + $vars, $errors);
        $this->assertSame([], $errors);

        return $plugin;
    }
}
