<?php

use PHPUnit\Framework\TestCase;
use VarDumper\Renderers\WebRenderer;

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

        $renderer->header([
            'logTime' => 'Time : 30-12-2026 09:50:17',
            'fileName' => 'File : functions.php',
            'lineNumber' => 'Line : 24',
        ]);

        $renderer->flush([
            'string (11) => "Hello World"'
        ]);

        $this->assertSame(
            file_get_contents(__DIR__ . '/../results/web.html'),
            trim(ob_get_clean(), "\n")
        );
    }
}
