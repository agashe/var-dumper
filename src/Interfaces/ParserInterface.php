<?php

namespace VarDumper\Interfaces;

/**
 * Parser Interface
 */
interface ParserInterface
{
    /**
     * Go through variable dump and extract all information.
     *
     * @param mixed $variable
     * @param string $key
     * @return void
     */
    public function process($variable, $key = '');

    /**
     * Get final output.
     *
     * @return array
     */
    public function getOutput();
}
