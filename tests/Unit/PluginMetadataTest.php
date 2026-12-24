<?php

namespace TabSwap\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Test Plugin Metadata (plugin.php)
 */
class PluginMetadataTest extends TestCase
{
    /**
     * Update checkers derive the GitHub repository from this URL
     */
    #[Test]
    public function it_points_to_the_plugin_repository(): void
    {
        $info = include __DIR__ . '/../../plugin.php';

        $this->assertSame(
            'https://github.com/markus-michalski/osticket-tab-swap',
            $info['url']
        );
    }
}
