<?php

namespace VarDumper\Interfaces;

/**
 * Var Dumper Interface
 */
interface DumperInterface
{
    /**
     * Dump an array of variables and return the output
     * on the desired stream (Web / CLI / File).
     *
     * @param array $variables
     * @return void
     */
    public function dump(array $variables);
}
