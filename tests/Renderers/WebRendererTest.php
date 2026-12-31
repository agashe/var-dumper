<?php

use PHPUnit\Framework\TestCase;
use VarDumper\Renderers\WebRenderer;
use VarDumper\TraceLog;

/**
 * WebRenderer Test
 */
class WebRendererTest extends TestCase
{
    /**
     * Test renderer output.
     *
     * @return void
     */
    public function testRendererOutput(): void
    {
        $renderer = new WebRenderer();

        ob_start();

        $renderer->header(
            new TraceLog('30-12-2026 09:50:17', 'functions.php', 24)
        );

        $renderer->flush([
            'string (11) => "Hello World"'
        ]);

        $this->assertSame(
            file_get_contents(__DIR__ . '/../results/web.html'),
            trim(ob_get_clean(), "\n")
        );
    }
}
