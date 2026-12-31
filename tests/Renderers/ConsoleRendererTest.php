<?php

use PHPUnit\Framework\TestCase;
use VarDumper\Renderers\ConsoleRenderer;
use VarDumper\TraceLog;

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

        $renderer->header(
            new TraceLog('30-12-2026 09:50:17', 'functions.php', 24)
        );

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
