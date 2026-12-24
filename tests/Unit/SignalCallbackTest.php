<?php

namespace TabSwap\Tests\Unit;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * Test Signal Callback (JavaScript Injection)
 *
 * Tests verify inline JavaScript injection behavior.
 */
class SignalCallbackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Include plugin files
        require_once __DIR__ . '/../../class.TabSwapPlugin.php';
        require_once __DIR__ . '/../../config.php';

        // scp/staff.inc.php defines this on every page of the Staff Control Panel
        if (!defined('OSTSCPINC')) {
            define('OSTSCPINC', true);
        }
    }

    /**
     * Verifies inline JavaScript is injected for Ticket objects
     */
    #[Test]
    public function it_injects_inline_javascript_for_ticket_objects(): void
    {
        $plugin = new \TabSwapPlugin();
        $ticket = $this->createMock(\Ticket::class);

        ob_start();
        $plugin->onObjectView($ticket);
        $output = ob_get_clean();

        // Assert: Inline script should be injected
        $this->assertStringContainsString(
            '<script data-plugin="tab-swap"',
            $output,
            'Plugin should inject inline JavaScript for Ticket objects'
        );
        $this->assertStringNotContainsString('data-version', $output);
    }

    /**
     * Verifies no injection for non-Ticket objects
     */
    #[Test]
    public function it_does_not_inject_for_non_ticket_objects(): void
    {
        $plugin = new \TabSwapPlugin();
        $task = new class {};

        ob_start();
        $plugin->onObjectView($task);
        $output = ob_get_clean();

        $this->assertEmpty(
            $output,
            'Plugin should NOT inject JavaScript for non-Ticket objects'
        );
    }

    /**
     * Verifies inline script has guard clauses
     */
    #[Test]
    public function it_includes_guard_clauses_in_inline_script(): void
    {
        $plugin = new \TabSwapPlugin();
        $ticket = $this->createMock(\Ticket::class);

        ob_start();
        $plugin->onObjectView($ticket);
        $output = ob_get_clean();

        // Check for element existence guards
        $this->assertStringContainsString(
            'post-reply-tab',
            $output,
            'Inline script should reference reply tab'
        );

        $this->assertStringContainsString(
            'post-note-tab',
            $output,
            'Inline script should reference note tab'
        );
    }

    /**
     * Runs in its own process, because a constant cannot be removed again
     */
    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    #[TestWith(['a"b', '<script data-plugin="tab-swap" nonce="a&quot;b">'])]
    #[TestWith([false, '<script data-plugin="tab-swap">'])]
    public function it_prints_the_csp_nonce(mixed $nonce, string $expected): void
    {
        define('CSP_NONCE', $nonce);

        ob_start();
        (new \TabSwapPlugin())->onObjectView(new \Ticket());

        $this->assertStringStartsWith($expected, ob_get_clean());
    }
}
