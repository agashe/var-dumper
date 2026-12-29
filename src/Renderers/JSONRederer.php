<?php

namespace VarDumper\Renderers;

use VarDumper\Interfaces\RendererInterface;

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
     * @var array $timestamp
     */
    protected array $timestamp;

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
        $newContent = [];
        $oldContent = json_decode(file_get_contents($this->jsonPath), true);

        $key = '';
        $data = [];
        $blocks = [];
        $blocksContent = [];

        foreach ($output as $i => $line) {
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

        // generate unique key for the dump
        $key = substr(md5(serialize($this->timestamp) . rand(1, 1000)), 0, 7);

        $newContent['dump_' . $key] = [
            'timestamp' => $this->timestamp,
            'data' => $data,
        ];

        file_put_contents(
            $this->jsonPath,
            json_encode(
                array_merge(($oldContent ?? []), $newContent),
                JSON_PRETTY_PRINT|JSON_FORCE_OBJECT
            )
        );
    }

    /**
     * Add the log header to the output.
     *
     * @param array $headerInfo
     * @return void
     */
    public function header(array $headerInfo): void
    {
        return;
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

    /**
     * Create timestamp.
     *
     * @param array $headerInfo
     * @return void
     */
    public function createTimestamp(array $headerInfo): void
    {
        $this->timestamp = [
            'time' => trim(explode('Time :', $headerInfo['logTime'])[1]),
            'file' => trim(explode(':', $headerInfo['fileName'])[1]),
            'line' => (int) explode(':', $headerInfo['lineNumber'])[1]
        ];
    }
}
