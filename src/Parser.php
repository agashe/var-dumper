<?php

namespace VarDumper;

use SplObjectStorage;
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
     * @var SplObjectStorage $objectsStorage - track object references
     */
    protected SplObjectStorage $objectsStorage;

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
        $this->objectsStorage = new SplObjectStorage();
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
        $variableValue = $variable;
        $type = gettype($variable);
        $variableType =  '';
        $line = '';

        // in case of arrays / objects we print the item's key
        // instead of the type
        //
        // also, in case the item is defined by a key and that key is a secret
        // value we should hide it, and of course will also override its type
        // to text!
        if ((!empty($key) || ($key === 0))) {
            $variableType = $key;

            if (in_array($key, $this->config->getSecrets())) {
                $variableValue = '*****';
                $type = 'string';
            }
        } else {
            $variableType = $type;
        }

        switch ($type) {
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
                // in case of invalid / non-utf8 characters
                else if (preg_match(
                    '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',
                    $variableValue) || !preg_match("//u", $variableValue)
                ) {
                    $variableType = 'Binary Data (' . strlen($variable) . ')';
                    $variableValue = "0x" . bin2hex($variableValue);
                }
                else if (preg_match(
                        "/^\/[\s\S]+\/[imsxADSUXJu]*$/",
                        $variableValue
                    ) !== 0
                ) {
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
                else if ($this->validateDatetime($variableValue)) {
                    $variableType = 'Date/Time (' . strlen($variable) . ')';
                }
                else if (preg_match('/^0[bB][01]+$/', $variableValue)) {
                    $variableType = 'Binary (' . strlen($variable) . ')';
                }
                else if (preg_match('/^0[oO][0-7]+$/', $variableValue)) {
                    $variableType = 'Octal (' . strlen($variable) . ')';
                }
                else if (preg_match('/^0[xX][0-9A-F]+$/i', $variableValue)) {
                    $variableType = 'Hexadecimal (' . strlen($variable) . ')';
                }
                else if (
                    (base64_decode($variableValue, true) !== false) &&
                    (base64_encode(base64_decode($variableValue))
                        === $variableValue)
                ) {
                    $variableType = 'Base64 (' . strlen($variable) . ')';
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
                if (json_encode($variable) === false
                    && json_last_error() === JSON_ERROR_RECURSION
                ) {
                    throw new \RuntimeException(
                        "Circular references was detected"
                    );
                }

                $this->processArray($variableValue, $key);
                break;
            case 'object':
                if ($this->objectsStorage->offsetExists($variable)) {
                    throw new \RuntimeException(
                        "Circular references was detected"
                    );
                }

                $this->objectsStorage->offsetSet($variable);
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
     * Get final output.
     *
     * @return array
     */
    public function getOutput()
    {
        return $this->output;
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
     * Check if the value is a valid datetime.
     *
     * @param string $value
     * @return bool
     */
    protected function validateDatetime(string $value)
    {
        if (strtotime($value) !== false) {
            return true;
        }

        $patterns = [
            '/^\d{2}:\d{2}$/', // HH:MM
            '/^\d{2}:\d{2}:\d{2}$/', // HH:MM:SS
            '/^(0[1-9]|1[0-2]):[0-5]\d$/', // 12-hour HH:MM
            '/^(0[1-9]|1[0-2]):[0-5]\d (AM|PM)$/i', // 12-hour HH:MM AM/PM
            '/^([01]\d|2[0-3]):[0-5]\d$/', // 24-hour HH:MM
            '/^([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', // 24-hour HH:MM:SS
            '/^\d{4}-\d{2}-\d{2}$/', // YYYY-MM-DD
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', // YYYY-MM-DD HH:MM
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', // ISO 8601 UTC
            '/^[0-9]{10}$/', // Unix timestamp (seconds)
            '/^\d{4}-\d{2}-\d{2}$/', // ISO date
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', // YYYY-MM-DD HH:MM:SS
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/', // ISO 8601 datetime
            // ISO 8601 with timezone offset
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/',
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', // ISO 8601 UTC
            '/^\d{2}\/\d{2}\/\d{4}$/', // DD/MM/YYYY or MM/DD/YYYY
            // MM/DD/YYYY HH:MM AM/PM
            '/^\d{2}\/\d{2}\/\d{4} \d{2}:\d{2} (AM|PM)$/i',
            // Weekday, Month DD, YYYY
            '/^[A-Za-z]+, [A-Za-z]+ \d{1,2}, \d{4}$/',
            // Weekday, Month DD, YYYY
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\.\d{1,6}$/',
            // ISO 8601 with timezone and region
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}\[[\w\/]+\]$/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value)) {
                return true;
            }
        }

        return false;
    }
}
