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
     * @var array $skipHeavyClasses
     *
     * A list of heavy classes to be ignored during dump, to enhance performance
     */
    protected array $skipHeavyClasses = [];

    /**
     * @var bool $hash - show/hide object id
     */
    protected bool $hash = true;

    /**
     * @var array $secrets - list of sensitive fields, that should be masked
     */
    protected array $secrets = [];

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

    /**
     * Set heavy classes to be ignored.
     *
     * @param array $value
     * @return void
     */
    public function setSkipHeavyClasses(array $value): void
    {
        $this->skipHeavyClasses = $value;
    }

    /**
     * Get heavy classes to be ignored.
     *
     * @return array
     */
    public function getSkipHeavyClasses(): array
    {
        return $this->skipHeavyClasses;
    }

    /**
     * Hash setter.
     *
     * @param bool $value
     * @return void
     */
    public function setHash(bool $value): void
    {
        $this->hash = $value;
    }

    /**
     * Hash getter.
     *
     * @return bool
     */
    public function getHash(): bool
    {
        return $this->hash;
    }

    /**
     * Secrets setter.
     *
     * @param array $value
     * @return void
     */
    public function setSecrets(array $value): void
    {
        $this->secrets = $value;
    }

    /**
     * Secrets getter.
     *
     * @return array
     */
    public function getSecrets(): array
    {
        return $this->secrets;
    }
}
