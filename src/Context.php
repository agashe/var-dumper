<?php

namespace VarDumper;

use VarDumper\Interfaces\ContextInterface;
use VarDumper\TraceLog;

/**
 * Context Class
 */
class Context implements ContextInterface
{
    /**
     * Get the trace log for the line that trigger the dumper.
     *
     * @return TraceLog
     */
    public function getTraceLog()
    {
        $debugBacktrace = debug_backtrace(
            DEBUG_BACKTRACE_PROVIDE_OBJECT | DEBUG_BACKTRACE_IGNORE_ARGS,
            3
        );

        return new TraceLog(
            date('d-m-Y h:i:s'),
            substr(
                $debugBacktrace[2]['file'],
                -1 * (
                    strlen($debugBacktrace[2]['file']) -
                    strrpos($debugBacktrace[2]['file'], '/', -1)
                    -1
                )
            ),
            $debugBacktrace[2]['line']
        );
    }
}
