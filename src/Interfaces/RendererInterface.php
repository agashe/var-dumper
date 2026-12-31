<?php

namespace VarDumper\Interfaces;

use VarDumper\TraceLog;

/**
 * Renderer Interface
 */
interface RendererInterface
{
    /**
     * Render the final output.
     *
     * @param array $output
     * @return void
     */
    public function flush(array $output);

    /**
     * Add the log header to the output.
     *
     * @param TraceLog $headerInfo
     * @return void
     */
    public function header(TraceLog $headerInfo);
}
