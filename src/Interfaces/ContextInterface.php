<?php

namespace VarDumper\Interfaces;

/**
 * Context Interface
 */
interface ContextInterface
{
    /**
     * Get the trace log for the line that trigger the dumper.
     *
     * @return array
     */
    public function getTraceLog();
}
