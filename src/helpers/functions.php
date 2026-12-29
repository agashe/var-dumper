<?php

use VarDumper\Dumper;
use VarDumper\Config;
use VarDumper\Renderers\ConsoleRenderer;
use VarDumper\Renderers\JSONRenderer;
use VarDumper\Renderers\PlainRenderer;
use VarDumper\Renderers\WebRenderer;

if (!function_exists('d')) {
    /**
     * Print variable/s information.
     *
     * @param mixed ...$vars
     * @return void
     */
    function d(mixed ...$vars): void {
        if (php_sapi_name() === 'cli') {
            $renderer = new ConsoleRenderer();
        } else {
            $renderer = new WebRenderer();
        }

        (new Dumper($renderer, new Config()))->dump($vars);
    }
}

if (!function_exists('dd')) {
    /**
     * Print variable/s information , then terminate.
     *
     * @param mixed ...$vars
     * @return never
     */
    function dd(mixed ...$vars): never {
        if (php_sapi_name() === 'cli') {
            $renderer = new ConsoleRenderer();
        } else {
            $renderer = new WebRenderer();

            // return HTTP 500 server error
            if (!headers_sent()) {
                header('HTTP/1.1 500 Internal Server Error');
            }
        }

        (new Dumper($renderer, new Config()))->dump($vars);

        // terminate execution
        exit(1);
    }
}

if (!function_exists('dump')) {
    /**
     * Print variable/s information.
     *
     * @param mixed ...$vars
     * @return void
     */
    function dump(mixed ...$vars): void {
        d(...$vars);
    }
}

if (!function_exists('dump_plain')) {
    /**
     * Print variable/s information to a plain TXT file.
     *
     * @param string $path
     * @param mixed ...$vars
     * @return void
     */
    function dump_plain(string $path, mixed ...$vars): void {
        (new Dumper(new PlainRenderer($path), new Config()))->dump($vars);
    }
}

if (!function_exists('dump_json')) {
    /**
     * Print variable/s information to a JSON file.
     *
     * @param string $path
     * @param mixed ...$vars
     * @return void
     */
    function dump_json(string $path, mixed ...$vars): void {
        (new Dumper(new JSONRenderer($path), new Config()))->dump($vars);
    }
}
