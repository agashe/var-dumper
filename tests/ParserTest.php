<?php

use PHPUnit\Framework\TestCase;
use VarDumper\Parser;

/**
 * Parser Test
 */
class ParserTest extends TestCase
{
    /**
     * @var Parser $parser
     */
    protected Parser $parser;

    /**
     * DumperTest SetUp
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->parser = new Parser();
    }

    /**
     * Test dump strings.
     *
     * @return void
     */
    public function testDumpStrings(): void
    {
        // please note most of these string are non UTF8
        foreach ([
            "Hello World",
            "Café",
            "Hello World! 1234567890",
            "À È Ì Ò Ù à è ì ò ù",
            "Price: €100",
            "こんにちは世界",
            "Café € “Hello” — naïve",
            "Café € “Hello” — naïve",
            "مرحبا Café € 日本語",
            "FranÃ§ais",
            "â€™ â€œ â€”",
            "Ã© Ã± Ã¼",
            "😀 😂 🚀 💻",
            "𝄞 𝕳 𝓐 𝐀",
            "\uD800",
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'string (11) => "Hello World"',
                'string (5) => "Café"',
                'string (23) => "Hello World! 1234567890"',
                'string (29) => "À È Ì Ò Ù à è ì ò ù"',
                'string (13) => "Price: €100"',
                'string (21) => "こんにちは世界"',
                'string (32) => "Café € “Hello” — naïve"',
                'string (32) => "Café € “Hello” — naïve"',
                'string (30) => "مرحبا Café € 日本語"',
                'string (11) => "FranÃ§ais"',
                'string (25) => "â€™ â€œ â€”"',
                'string (14) => "Ã© Ã± Ã¼"',
                'string (19) => "😀 😂 🚀 💻"',
                'string (19) => "𝄞 𝕳 𝓐 𝐀"',
                'string (6) => "\uD800"',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump non UTF8 strings.
     *
     * @return void
     */
    public function testDumpNonUTF8Strings(): void
    {
        foreach ([
            "\x00\x01\x02\x03\x04\x05",
            "\xFF\xFE\xFD\xFC",
            "\x89PNG\x1A"
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump numeric.
     *
     * @return void
     */
    public function testDumpNumeric(): void
    {
        foreach ([
            PHP_INT_MAX,
            PHP_INT_MIN,
            PHP_INT_MAX - 1,
            PHP_INT_MIN + 1,
            0,
            -0,
            1,
            -1,
            2147483647,
            -2147483648,
            PHP_FLOAT_MAX,
            -PHP_FLOAT_MAX,
            PHP_FLOAT_MIN,
            -PHP_FLOAT_MIN,
            PHP_FLOAT_EPSILON,
            0.0,
            -0.0,
            INF,
            -INF,
            NAN
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'integer => 9223372036854775807',
                'integer => -9223372036854775808',
                'integer => 9223372036854775806',
                'integer => -9223372036854775807',
                'integer => 0',
                'integer => 0',
                'integer => 1',
                'integer => -1',
                'integer => 2147483647',
                'integer => -2147483648',
                'double => 1.7976931348623E+308',
                'double => -1.7976931348623E+308',
                'double => 2.2250738585072E-308',
                'double => -2.2250738585072E-308',
                'double => 2.2204460492503E-16',
                'double => 0',
                'double => -0',
                'double => INF',
                'double => -INF',
                'double => NAN',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump boolean.
     *
     * @return void
     */
    public function testDumpBoolean(): void
    {

    }

    /**
     * Test dump nullable.
     *
     * @return void
     */
    public function testDumpNullable(): void
    {

    }

    /**
     * Test dump URL.
     *
     * @return void
     */
    public function testDumpURL(): void
    {

    }

    /**
     * Test dump email.
     *
     * @return void
     */
    public function testDumpEmail(): void
    {

    }

    /**
     * Test dump serializable.
     *
     * @return void
     */
    public function testDumpSerializable(): void
    {

    }

    /**
     * Test dump regex.
     *
     * @return void
     */
    public function testDumpRegex(): void
    {

    }

    /**
     * Test dump date.
     *
     * @return void
     */
    public function testDumpDate(): void
    {

    }
}
