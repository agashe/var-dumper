<?php

namespace VarDumper\Interfaces;

use VarDumper\TraceLog;

/**
 * Context Interface
 */
interface ContextInterface
{
    /**
     * Get the trace log for the line that trigger the dumper.
     *
     * @return TraceLog
     */
    public function getTraceLog();
}
