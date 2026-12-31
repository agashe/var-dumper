<?php

namespace VarDumper\Renderers;

use VarDumper\Interfaces\RendererInterface;
use VarDumper\TraceLog;

/**
 * JSON Renderer Class
 */
class JSONRenderer implements RendererInterface
{
    /**
     * @var string $jsonPath
     */
    protected string $jsonPath;

    /**
     * @var TraceLog $headerInfo
     */
    protected TraceLog $headerInfo;

    /**
     * JSON Renderer Constructor.
     *
     * @param string $jsonPath
     */
    public function __construct(string $jsonPath)
    {
        if (!file_exists($jsonPath)) {
            throw new \InvalidArgumentException(
                'The path ' . $jsonPath . ' does not exist!'
            );
        }

        if (strtolower(pathinfo($jsonPath, PATHINFO_EXTENSION)) !== 'json') {
            throw new \InvalidArgumentException(
                'Invalid JSON file: ' . $jsonPath . ' was provided!'
            );
        }

        $this->jsonPath = $jsonPath;
    }

    /**
     * Render the final output.
     *
     * @param array $output
     * @return void
     */
    public function flush(array $output): void
    {
        $key = '';
        $data = [];
        $blocks = [];
        $content = [];
        $blocksContent = [];

        foreach ($output as $line) {
            if (strpos($line, '=>') !== false) {
                $parts = explode('=>', $line, 2);
                $key = strval(trim($parts[0]));
                $value =  $this->castValue($parts[1]);
            }

            if (strpos($line, '=> {}') !== false ||
                strpos($line, '=> []') !== false
            ) {
                if (isset($blocks[count($blocks) - 1])) {
                    $blocksContent[$blocks[count($blocks) - 1]][$key] = [];
                } else {
                    $data[$key] = [];
                }
            }
            else if (strpos($line, '=> {') !== false ||
                strpos($line, '=> [') !== false
            ) {
                $blocks[] = $key;
            }
            else if (trim($line) === '}' || trim($line) === ']') {
                if (isset($blocks[count($blocks) - 2])) {
                    $blocksContent[$blocks[count($blocks) - 2]]
                        [$blocks[count($blocks) - 1]] =
                            $blocksContent[$blocks[count($blocks) - 1]];
                }
                else if (isset($blocks[count($blocks) - 1])) {
                    $data[$blocks[count($blocks) - 1]] =
                        $blocksContent[$blocks[count($blocks) - 1]];
                }

                unset($blocksContent[count($blocks) - 1]);
                unset($blocks[count($blocks) - 1]);
                $blocks = array_values($blocks);
            }
            else if (strpos($line, '=>') !== false) {
                if (isset($blocks[count($blocks) - 1])) {
                    $blocksContent[$blocks[count($blocks) - 1]][strval($key)]
                        = $value;
                } else {
                    $data[$key] = $value;
                }
            }
            else {
                $value = $this->castValue($line);

                if (isset($blocks[count($blocks) - 1])) {
                    $block[$blocks[count($blocks) - 1]]['value'] = $value;
                } else {
                    $data['value'] = $value;
                }
            }
        }

        $content = [];

        if (!empty($this->headerInfo)) {
            $content = [
                'time' => $this->headerInfo->getTimestamp(),
                'file' => $this->headerInfo->getFile(),
                'line' => $this->headerInfo->getLine(),
            ];
        }

        $content['data'] = $data;

        file_put_contents(
            $this->jsonPath,
            json_encode($content, JSON_UNESCAPED_SLASHES|
                JSON_UNESCAPED_UNICODE|
                JSON_INVALID_UTF8_SUBSTITUTE|
                JSON_FORCE_OBJECT
            ) . "\n",
            FILE_APPEND | LOCK_EX
        );
    }

    /**
     * Add the log header to the output.
     *
     * @param TraceLog $headerInfo
     * @return void
     */
    public function header(TraceLog $headerInfo): void
    {
        $this->headerInfo = $headerInfo;
    }

    /**
     * Convert string value to the proper type.
     *
     * @param string $val
     * @return mixed
     */
    private function castValue(string $val): mixed
    {
        $result = null;

        if (is_numeric($val)) {
            $result = (strpos($val, '.')) ? floatval($val) : intval($val);
        }
        else if (($val == 'false') || ($val == 'true')) {
            $result = ($val == 'true');
        }
        else if ($val == 'NULL') {
            $result = null;
        }
        else {
            $result = trim($this->removeQuotes($val));
        }

        return $result;
    }

    /**
     * Remove quotes from string value.
     *
     * @param string $val
     * @return string
     */
    private function removeQuotes(string $val): string
    {
        return str_replace(['"', "'"], '', $val);
    }
}
