<?php

namespace VarDumper\Interfaces;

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
     * @param array $headerInfo
     * @return void
     */
    public function header(array $headerInfo);
}
