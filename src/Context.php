<?php

namespace VarDumper;

use VarDumper\Interfaces\ContextInterface;

/**
 * Context Class
 */
class Context implements ContextInterface
{
    /**
     * Get the trace log for the line that trigger the dumper.
     *
     * @return array
     */
    public function getTraceLog()
    {
        $debugBacktrace = debug_backtrace(
            DEBUG_BACKTRACE_PROVIDE_OBJECT | DEBUG_BACKTRACE_IGNORE_ARGS,
            3
        );

        return [
            'logTime' => 'Time : ' . date('d-m-Y h:i:s'),
            'lineNumber' => 'Line : ' . $debugBacktrace[2]['line'],
            'fileName' => 'File : ' . substr(
                $debugBacktrace[2]['file'],
                -1 * (
                    strlen($debugBacktrace[2]['file']) -
                    strrpos($debugBacktrace[2]['file'], '/', -1)
                    -1
                )
            )
        ];
    }
}
