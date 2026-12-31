<?php

use PHPUnit\Framework\TestCase;
use VarDumper\Renderers\JSONRenderer;

/**
 * JSONRenderer Test
 */
class JSONRendererTest extends TestCase
{
    /**
     * JSONRendererTest SetUp
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        // create output files
        if (!is_dir(__DIR__ . '/../output')) {
            mkdir(__DIR__ . '/../output');
        }

        touch(__DIR__ . '/../output/dump.json');
    }

    /**
     * JSONRendererTest TearDown
     *
     * @return void
     */
    public function tearDown(): void
    {
        parent::tearDown();

        // remove output files
        if (file_exists(__DIR__ . '/../output/dump.json')) {
            unlink(__DIR__ . '/../output/dump.json');
        }

        if (is_dir(__DIR__ . '/../output')) {
            rmdir(__DIR__ . '/../output');
        }
    }

    /**
     * Test renderer output.
     *
     * @return void
     */
    public function testRendererOutput(): void
    {
        $renderer = new JSONRenderer(__DIR__ . '/../output/dump.json');

        $renderer->header([
            'logTime' => 'Time : 30-12-2026 09:50:17',
            'fileName' => 'File : functions.php',
            'lineNumber' => 'Line : 24',
        ]);

        $renderer->flush([
            'array (2) => [',
            '    [a] array (2) => [',
            '        0 => 1',
            '        [b] array (3) => [',
            '            0 => 2',
            '            1 => 3',
            '            [c] array (2) => [',
            '                [d] array (2) => [',
            '                    0 => 4',
            '                    1 => 5',
            '                ]',
            '                0 => 6',
            '            ]',
            '        ]',
            '    ]',
            '    [0] array (2) => [',
            '        [x] array (2) => [',
            '            [y] array (2) => [',
            '                0 => 7',
            '                z => 8',
            '            ]',
            '            0 => 9',
            '        ]',
            '        [tail] array (1) => [',
            '            [0] array (2) => [',
            '                0 => 10',
            '                k => 11',
            '            ]',
            '        ]',
            '    ]',
            ']',
        ]);

        $this->assertSame(
            file_get_contents(__DIR__ . '/../results/dump.json'),
            file_get_contents(__DIR__ . '/../output/dump.json')
        );
    }
}
