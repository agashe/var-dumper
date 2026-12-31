<?php

namespace VarDumper;

/**
 * TraceLog CLass
 */
class TraceLog
{
    /**
     * @var string $timestamp
     */
    protected string $timestamp;

    /**
     * @var string $file
     */
    protected string $file;

    /**
     * @var int $line
     */
    protected int $line;

    /**
     * TraceL Constructor.
     *
     * @param string $timestamp
     * @param string $file
     * @param int $line
     */
    public function __construct(string $timestamp, string $file, int $line)
    {
        $this->timestamp = $timestamp;
        $this->file = $file;
        $this->line = $line;
    }

    /**
     * Timestamp setter.
     *
     * @param string $value
     * @return void
     */
    public function setTimestamp(string $value): void
    {
        $this->timestamp = $value;
    }

    /**
     * Timestamp getter.
     *
     * @return string
     */
    public function getTimestamp(): string
    {
        return $this->timestamp;
    }

    /**
     * File setter.
     *
     * @param string $value
     * @return void
     */
    public function setFile(string $value): void
    {
        $this->file = $value;
    }

    /**
     * File getter.
     *
     * @return string
     */
    public function getFile(): string
    {
        return $this->file;
    }

    /**
     * Line setter.
     *
     * @param int $value
     * @return void
     */
    public function setLine(int $value): void
    {
        $this->line = $value;
    }

    /**
     * Line getter.
     *
     * @return int
     */
    public function getLine(): int
    {
        return $this->line;
    }
}
