<?php

namespace TabSwap\Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Test a ticket view from the installation to the output, in the order of osTicket
 */
class TicketRequestTest extends TestCase
{
    /**
     * Runs in its own process, because osTicket defines OSTSCPINC after bootstrap()
     */
    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function it_outputs_the_script_after_the_installation(): void
    {
        require_once __DIR__ . '/../../class.TabSwapPlugin.php';

        $plugin = new \TabSwapPlugin();
        $this->assertTrue($plugin->enable());

        (new \PluginManager())->bootstrap($plugin);
        $this->assertNull($plugin->config);

        $this->assertFalse(defined('OSTSCPINC'));
        define('OSTSCPINC', true);

        ob_start();
        \Signal::send('object.view', new \Ticket());
        $output = ob_get_clean();

        $this->assertSame(1, substr_count($output, '<script data-plugin="tab-swap">'));
        // The handler must not load a config: it would belong to no instance
        $this->assertNull($plugin->config);
    }
}
