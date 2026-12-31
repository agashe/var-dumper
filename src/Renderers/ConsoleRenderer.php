<?php

namespace VarDumper\Renderers;

use VarDumper\Interfaces\RendererInterface;
use VarDumper\TraceLog;

/**
 * Cli Handler Class
 */
class ConsoleRenderer implements RendererInterface
{
    /**
     * ANSI Color Codes.
     *
     * Source : https://en.wikipedia.org/wiki/ANSI_escape_code#Colors
     */
    private $colors = [
        'header' => 91, // Bright Red
        'group' => 93, // Bright Yellow
        'type' => 34, // Blue
        'value' => 32, // Green
        'arrow' => 36, // Cyan
    ];

    /**
     * Render the final output.
     *
     * @param array $output
     * @return void
     */
    public function flush(array $output)
    {
        foreach ($output as $line) {
            if (strpos($line, '=> {') !== false ||
                strpos($line, '=> [') !== false ||
                $line === '}' ||
                $line === ']'
            ) {
                $this->print($line . "\n", $this->colors['group']);
            }
            else if (strpos($line, '=>') !== false) {
                $parts = explode('=>', $line, 2);

                $this->print($parts[0], $this->colors['type']);
                $this->print("=>", $this->colors['arrow']);
                $this->print($parts[1] . "\n", $this->colors['value']);
            }
            else {
                $this->print($line . "\n", $this->colors['value']);
            }
        }
    }

    /**
     * Add the log header to the output.
     *
     * @param TraceLog $headerInfo
     * @return void
     */
    public function header(TraceLog $headerInfo)
    {
        $this->print(
            "[ Time : {$headerInfo->getTimestamp()} / " .
            "File : {$headerInfo->getFile()} / " .
            "Line : {$headerInfo->getLine()} ]\n\n",
            $this->colors['header']
        );
    }

    /**
     * Print colorful text if the terminal supports colors.
     *
     * @param string $content
     * @param string $color
     * @return void
     */
    public function print($content, $color = '')
    {
        // detect terminal colors !!!
        if (!isset($_SERVER['FORCE_COLOR']) && (!stream_isatty(STDOUT) ||
            isset($_SERVER['NO_COLOR']) ||
            empty($color)
        )) {
            print $content;
        } else {
            print "\033[{$color}m{$content}\033[0m";
        }
    }
}
