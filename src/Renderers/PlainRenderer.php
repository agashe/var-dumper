<?php

namespace VarDumper\Renderers;

use VarDumper\Interfaces\RendererInterface;
use VarDumper\TraceLog;

/**
 * Plain Renderer Class
 */
class PlainRenderer implements RendererInterface
{
    /**
     * @var string $filePath
     */
    private $filePath;

    /**
     * Plain Renderer Constructor.
     *
     * @param string $filePath
     */
    public function __construct(string $filePath)
    {
        // save file path
        if (!file_exists($filePath)) {
            throw new \InvalidArgumentException('Invalid file path to dump !!');
        }

        $this->filePath = $filePath;
    }

    /**
     * Render the final output.
     *
     * @param array $output
     * @return void
     */
    public function flush(array $output)
    {
        foreach ($output as $line) {
            $this->write("$line\n");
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
        $this->write("[ Time : {$headerInfo->getTimestamp()} / " .
            "File : {$headerInfo->getFile()} / " .
            "Line : {$headerInfo->getLine()} ]\n\n");
    }

    /**
     * Append content to file.
     *
     * @param string $content
     * @return void
     */
    private function write($content)
    {
        file_put_contents($this->filePath, $content, FILE_APPEND | LOCK_EX);
    }
}
