<?php

use PHPUnit\Framework\TestCase;
use VarDumper\Renderers\ConsoleRenderer;

/**
 * ConsoleRenderer Test
 */
class ConsoleRendererTest extends TestCase
{
    /**
     * Test renderer output.
     *
     * @return void
     */
    public function testRendererOutput(): void
    {
        $renderer = new ConsoleRenderer();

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
            <<<EXCEPTED
            [ Time : 30-12-2026 09:50:17 / File : functions.php / Line : 24 ]

            string (11) => "Hello World"
            EXCEPTED,
            trim(ob_get_clean(), "\n")
        );
    }
}
