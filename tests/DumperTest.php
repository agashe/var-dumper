<?php

use PHPUnit\Framework\TestCase;
use VarDumper\Config;
use VarDumper\Dumper;
use VarDumper\Renderers\PlainRenderer;

/**
 * Var Dumper Test
 */
class DumperTest extends TestCase
{
    /**
     * DumperTest SetUp
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        // create output files
        if (!is_dir(__DIR__ . '/output')) {
            mkdir(__DIR__ . '/output');
        }

        touch(__DIR__ . '/output/file.txt');
        touch(__DIR__ . '/output/file.json');
    }

    /**
     * DumperTest TearDown
     *
     * @return void
     */
    public function tearDown(): void
    {
        parent::tearDown();

        // remove output files
        if (file_exists(__DIR__ . '/output/file.txt')) {
            unlink(__DIR__ . '/output/file.txt');
        }

        if (file_exists(__DIR__ . '/output/file.json')) {
            unlink(__DIR__ . '/output/file.json');
        }

        if (is_dir(__DIR__ . '/output')) {
            rmdir(__DIR__ . '/output');
        }
    }

    /**
     * Test dump data to CLI output.
     *
     * @return void
     */
    public function testDumpCli(): void
    {
        ob_start();

        $this->runDumper($this->getDumpFunction('cli'));

        $this->assertTrue(
            $this->checkResults(
                ob_get_clean(),
                file_get_contents(__DIR__ . "/results/cli.txt")
            )
        );
    }

    /**
     * Test dump data to Web output.
     *
     * @return void
     */
    public function testDumpWeb(): void
    {
        ob_start();

        $this->runDumper($this->getDumpFunction('web'));

        $this->assertTrue(
            $this->checkResults(
                ob_get_clean(),
                file_get_contents(__DIR__ . "/results/web.html")
            )
        );
    }

    /**
     * Test dump data to a plain TXT file.
     *
     * @return void
     */
    public function testDumpPlain(): void
    {
        $this->runDumper($this->getDumpFunction('file'));

        $this->assertTrue(
            $this->checkResults(
                file_get_contents(__DIR__ . "/output/file.txt"),
                file_get_contents(__DIR__ . "/results/file.txt")
            )
        );
    }

    /**
     * Test dump data to a json file.
     *
     * @return void
     */
    public function testDumpJsonFile(): void
    {
        $this->runDumper($this->getDumpFunction('json'));

        $this->assertTrue(
            $this->checkResults(
                file_get_contents(__DIR__ . "/output/file.json"),
                file_get_contents(__DIR__ . "/results/file.json")
            )
        );
    }

    /**
     * Test dumper will throw exception if the dump file is not found.
     *
     * @return void
     */
    public function testDumperWillThrowExceptionIfTheDumpFileIsNotFound(): void
    {
        $this->expectException(\InvalidArgumentException::class);


        (new Dumper(new PlainRenderer('unknown'), new Config()))->dump();
    }
}
