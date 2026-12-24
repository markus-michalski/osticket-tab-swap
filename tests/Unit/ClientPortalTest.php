<?php

namespace TabSwap\Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Test the plugin on the customer's ticket page
 *
 * osTicket sends object.view there as well (#5).
 */
class ClientPortalTest extends TestCase
{
    /**
     * Runs in its own process, because other tests define OSTSCPINC
     */
    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function it_outputs_nothing(): void
    {
        require_once __DIR__ . '/../../class.TabSwapPlugin.php';

        $this->assertFalse(defined('OSTSCPINC'));

        $plugin = new \TabSwapPlugin();

        ob_start();
        $plugin->onObjectView($this->createMock(\Ticket::class));

        $this->assertSame('', ob_get_clean());
    }
}
