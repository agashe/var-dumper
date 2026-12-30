<?php

namespace VarDumper;

use VarDumper\Parser;
use VarDumper\Config;
use VarDumper\Interfaces\DumperInterface;
use VarDumper\Interfaces\RendererInterface;
use VarDumper\Renderers\JSONRenderer;

/**
 * Var Dumper Class
 */
class Dumper implements DumperInterface
{
    /**
     * @var string VarDumper output types
     */
    public const VAR_DUMPER_OUTPUT_CLI = 'cli';
    public const VAR_DUMPER_OUTPUT_WEB = 'web';
    public const VAR_DUMPER_OUTPUT_FILE = 'file';

    /**
     * @var RendererInterface $renderer
     */
    protected RendererInterface $renderer;

    /**
     * @var Parser $parser
     */
    protected Parser $parser;

    /**
     * @var Config $config
     */
    protected Config $config;

    /**
     * Var Dumper Constructor.
     *
     * @param RendererInterface $renderer
     * @param Config $config
     */
    public function __construct(RendererInterface $renderer, Config $config)
    {
        $this->renderer = $renderer;
        $this->config = $config;

        $this->parser = new Parser($config);
    }

    /**
     * Dump an array of variables and return the output
     * on the desired stream (Web / CLI / File).
     *
     * @param array $variables
     * @param string $filePath
     * @return void
     */
    public function dump(
        array $variables,
        string $filePath = ''
    ) {
        if (empty($variables)) {
            $variables[] = null;
        }

        // we don't print log headers for JSON !! instead we use timestamps
        // inside the dump block
        if ($this->renderer instanceof JSONRenderer) {
            $this->config->setHeader(false);

            $this->renderer->createTimestamp(
                $this->parser->getHeaderInfo()
            );
        }

        if ($this->config->getHeader()) {
            $this->renderer->header($this->parser->getHeaderInfo());
        }

        foreach ($variables as $variable) {
            $this->parser->process($variable);
        }

        $this->renderer->flush($this->parser->getOutput());
    }
}
