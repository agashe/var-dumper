<?php

namespace VarDumper;

use VarDumper\Interfaces\ParserInterface;

/**
 * Parser Class
 */
class Parser implements ParserInterface
{
    /**
     * @var array $output
     */
    protected $output;

    /**
     * @var int $indentation
     */
    protected int $indentation;

    /**
     * @var Config $config
     */
    protected Config $config;

    /**
     * Parser Constructor.
     *
     * @param Config $config
     */
    public function __construct(Config $config)
    {
        $this->output = [];
        $this->indentation = 0;
        $this->config = $config;
    }

    /**
     * Dump the variable details.
     *
     * @param mixed $variable
     * @param string $key
     * @return void
     */
    public function process($variable, $key = '')
    {
        // in case of arrays / objects we print the item's key
        // instead of the type
        $variableType = (!empty($key) || ($key === 0)) ?
            $key : gettype($variable);

        $variableValue = $variable;
        $line = '';

        switch (gettype($variable)) {
            case 'integer':
            case 'float':
            case 'double':
                if (is_nan($variableValue)) {
                    $variableValue = 'NAN';
                }

                $line = "{$variableType} => {$variableValue}";
                break;
            case 'NULL':
                if (!empty($key) || ($key === 0)) {
                    $line = "{$variableType} => NULL";
                } else {
                    $line = "NULL";
                }

                break;
            case 'string':
                // don't add the special types inside the array , objects and
                // resources , since will make the dump confusing !
                if (!empty($key) && ($key !== 0)) {
                    $variableValue = $this->addQuotes($variableValue);
                    $line = "{$variableType} => {$variableValue}";

                    break;
                }
                else if (preg_match("/^\/[\s\S]+\/$/", $variableValue) !== 0) {
                    $variableType = 'RegExp (' . strlen($variable) . ')';
                    $line = "{$variableType} => {$variableValue}";

                    break;
                }
                else if (@unserialize($variableValue) !== false) {
                    $variableType = 'Serializable (' . strlen($variable) . ')';
                }
                else if (filter_var($variableValue, FILTER_VALIDATE_URL)) {
                    $variableType = 'URL (' . strlen($variable) . ')';
                }
                else if (filter_var($variableValue, FILTER_VALIDATE_EMAIL)) {
                    $variableType = 'Email (' . strlen($variable) . ')';
                }
                else if (strtotime($variableValue) !== false && (
                    strpos($variableValue, '-') !== false ||
                    strpos($variableValue, '/') !== false ||
                    strpos($variableValue, ':') !== false
                )) {
                    $variableType = 'Date/Time (' . strlen($variable) . ')';
                }
                else {
                    if (empty($key) && ($key !== 0)) {
                        $variableType = 'string (' . strlen($variable) . ')';
                    }
                }

                $variableValue = $this->addQuotes($variableValue);
                $line = "{$variableType} => {$variableValue}";

                break;
            case 'boolean':
                $variableValue = $this->boolToString($variableValue);
                $line = "{$variableType} => {$variableValue}";
                break;
            case 'array':
                $this->processArray($variableValue, $key);
                break;
            case 'object':
                $this->processObject($variableValue, $key);
                break;
            case 'resource':
                $this->processResource($variableValue, $key);
                break;
            default:
                $serialize = serialize($variableValue);
                $line = "{$variableType} => {$serialize}";
        }

        if (!empty(trim($line))) {
            $this->output[] = $this->getIndentation() . $line;
        }
    }

    /**
     * Add quotes to a string value.
     *
     * @param string $val
     * @return string
     */
    protected function addQuotes($val)
    {
        return '"' . $val . '"';
    }

    /**
     * Convert boolean value into a string representation.
     *
     * @param bool $val
     * @return string
     */
    protected function boolToString($val)
    {
        return $val ? 'true' : 'false';
    }

    /**
     * Get line indentation.
     *
     * @return string
     */
    protected function getIndentation()
    {
        $spaces = "";

        for ($i = 0;$i < $this->indentation;$i++) {
            $spaces .= " ";
        }

        return $spaces;
    }

    /**
     * Iterate over an array and get all of its items.
     *
     * @param array $array
     * @param string $key
     * @return void
     */
    protected function processArray($array, $key = '')
    {
        $type = 'array';

        if (!empty($key) || ($key === 0)) {
            $type = "[{$key}] array";
        }

        if (count($array)) {
           $this->output[] = $this->getIndentation() .
                "{$type} (" . count($array) . ") => [";
        } else {
            $this->output[] = $this->getIndentation() .
                 "{$type} (" . count($array) . ") => []";

            return;
        }

        $this->indentation += 4;

        foreach ($array as $key => $value) {
            $this->process($value, $key);
        }

        $this->indentation -= 4;

        $this->output[] = $this->getIndentation() . "]";
    }

    /**
     * Get resource's details.
     *
     * @param resource $resource
     * @param string $key
     * @return void
     */
    protected function processResource($resource, $key = '')
    {
        $type = $resource;

        if (!empty($key) || ($key === 0)) {
            $type = "[{$key}] $resource";
        }

        $resourceDetails = stream_get_meta_data($resource);
        $resourceDetails['options'] = stream_context_get_options($resource);

        $resourceHeader = $this->getIndentation() . "{$type} => {";

        // remove the resource hash if it's disabled
        if (!$this->config->getHash()) {
            $resourceHeader = str_replace(
                get_resource_id($resource),
                '',
                $resourceHeader
            );
        }

        $this->output[] = $resourceHeader;

        $this->indentation += 4;

        foreach ($resourceDetails as $_key => $value) {
            $this->process($value, $_key);
        }

        $this->indentation -= 4;

        $this->output[] = $this->getIndentation() . "}";
    }

    /**
     * Get object's details.
     *
     * @param object $object
     * @param string $key
     * @return void
     */
    protected function processObject($object, $key = '')
    {
        $className = get_class($object);
        $reflection = new \ReflectionClass($object);
        $objectDetails = $reflection->getProperties();
        $objectId = ($this->config->getHash()) ? spl_object_id($object) : '';

        // handle anonymous class
        if ($reflection->isAnonymous()) {
            $className = "class@anonymous";
        }

        // handle closures
        if ($className === 'Closure') {
            $objectDetails = [];

            $reflectionFunction = new \ReflectionFunction($object);
            $parameters  = $reflectionFunction->getParameters();

            foreach ($parameters as $parameter) {
                $reflectionParameter = new \ReflectionParameter(
                    $object,
                    $parameter->name
                );

                $objectDetails[$parameter->name] =
                    $reflectionParameter->isOptional() ?
                        'optional' : 'required';
            }
        }

        $type = 'object';

        if (!empty($key) || ($key === 0)) {
            $type = "[{$key}] object";
        }

        if (count($objectDetails)) {
            $this->output[] =  $this->getIndentation() .
                "{$type} ({$className}) " .
                "#{$objectId} " .
                "(" . count($objectDetails) . ") " .
                "=> {";
        } else {
            $this->output[] =  $this->getIndentation() .
                "{$type} ({$className}) " .
                "#{$objectId} " .
                "(" . count($objectDetails) . ") " .
                "=> {}";

            return;
        }

        $this->indentation += 4;

        if ($className === 'Closure') {
            foreach ($objectDetails as $key => $value) {
                // handle PHP special character
                $key = strval(str_replace(["*", "\u0000", "\0"], '', $key));

                // handler protected properties
                if (preg_match("/{$className}/", $key)) {
                    $key = str_replace($className, '', $key) . ' (protected)';
                }

                $this->process($value, $key);
            }
        } else {
            foreach ($objectDetails as $property) {
                $this->process(
                    !$property->isInitialized($object) ||
                    empty($property->getValue($object)) ?
                        ($property->getType() != null ?
                            "(uninitialized) " . $property->getType()->getName()
                            : null) : $property->getValue($object),
                    $property->getName() . ($property->isPrivate() ?
                        ' (protected)' : '')
                );
            }
        }

        $this->indentation -= 4;

        $this->output[] =  $this->getIndentation() . "}";
    }

    /**
     * Get header info.
     *
     * @return array
     */
    public function getHeaderInfo()
    {
        $debugBacktrace = debug_backtrace(
            DEBUG_BACKTRACE_PROVIDE_OBJECT | DEBUG_BACKTRACE_IGNORE_ARGS,
            2
        );

        return [
            'logTime' => 'Time : ' . date('d-m-Y h:i:s'),
            'lineNumber' => 'Line : ' . $debugBacktrace[1]['line'],
            'fileName' => 'File : ' . substr(
                $debugBacktrace[1]['file'],
                -1 * (
                    strlen($debugBacktrace[1]['file']) -
                    strrpos($debugBacktrace[1]['file'], '/', -1)
                    -1
                )
            )
        ];
    }

    /**
     * Get final output.
     *
     * @return array
     */
    public function getOutput()
    {
        return $this->output;
    }
}
