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
        $plugin = $this->createPlugin(0);

        $this->assertTrue($plugin->enable());

        $this->assertCount(1, $plugin->addedInstances);
        $this->assertSame('Tab Swap', $plugin->addedInstances[0]['name']);
        $this->assertSame(1, $plugin->addedInstances[0]['isactive']);
        $this->assertArrayHasKey('enabled', $plugin->addedInstances[0]);
        $this->assertSame(1, $plugin->addedInstances[0]['enabled']);
    }

    /**
     * @test
     */
    public function it_keeps_an_existing_instance(): void
    {
        $plugin = $this->createPlugin(1);

        $this->assertTrue($plugin->enable());

        $this->assertSame([], $plugin->addedInstances);
    }

    /**
     * @test
     * No instance is loaded here: a value set now would belong to no instance (#7)
     */
    public function it_writes_no_config(): void
    {
        $config = $this->createMock(\PluginConfig::class);
        $config->expects($this->never())->method('set');

        $plugin = $this->createPlugin(0);
        $plugin->useConfig($config);

        $this->assertTrue($plugin->enable());
    }

    /**
     * @test
     */
    public function it_offers_only_the_switch_as_option(): void
    {
        $this->assertSame(['enabled'], array_keys((new \TabSwapConfig())->getOptions()));
    }

    /**
     * Plugin with the core methods that enable() needs
     */
    private function createPlugin(int $numInstances): \TabSwapPlugin
    {
        return new class($numInstances) extends \TabSwapPlugin {
            /** @var array<int, array<string, mixed>> */
            public $addedInstances = [];

            /** @var int */
            private $numInstances;

            public function __construct(int $numInstances)
            {
                parent::__construct();
                $this->numInstances = $numInstances;
            }

            public function useConfig(\PluginConfig $config): void
            {
                $this->config = $config;
            }

            public function getName()
            {
                return 'Tab Swap';
            }

            public function getNumInstances()
            {
                return $this->numInstances;
            }

            public function addInstance($vars, &$errors)
            {
                $this->addedInstances[] = $vars;
                return true;
            }
        };
    }
}
