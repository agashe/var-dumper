<?php

namespace VarDumper;

/**
 * Config CLass
 */
class Config
{
    /**
     * @var int $depth - depth of the nested-items
     */
    protected int $depth = 10;

    /**
     * @var int $limit - limit of strings
     */
    protected int $limit = 500;

    /**
     * @var int $count - count of items in objects and arrays
     */
    protected int $count = 5;

    /**
     * @var bool $header - show/hide trace header
     */
    protected bool $header = true;

    /**
     * Depth setter.
     *
     * @param int $value
     * @return void
     */
    public function setDepth(int $value): void
    {
        $this->depth = $value;
    }

    /**
     * Depth getter.
     *
     * @return int
     */
    public function getDepth(): int
    {
        return $this->depth;
    }

    /**
     * Limit setter.
     *
     * @param int $value
     * @return void
     */
    public function setLimit(int $value): void
    {
        $this->depth = $value;
    }

    /**
     * Limit getter.
     *
     * @return int
     */
    public function getLimit(): int
    {
        return $this->depth;
    }

    /**
     * Count setter.
     *
     * @param int $value
     * @return void
     */
    public function setCount(int $value): void
    {
        $this->count = $value;
    }

    /**
     * Count getter.
     *
     * @return int
     */
    public function getCount(): int
    {
        return $this->count;
    }

    /**
     * Header setter.
     *
     * @param bool $value
     * @return void
     */
    public function setHeader(bool $value): void
    {
        $this->header = $value;
    }

    /**
     * Header getter.
     *
     * @return bool
     */
    public function getHeader(): bool
    {
        return $this->header;
    }
}
