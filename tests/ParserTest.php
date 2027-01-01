<?php

use PHPUnit\Framework\TestCase;
use VarDumper\Config;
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
     * ParserTest SetUp
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        // disable objects hash
        $config = new Config();
        $config->setHash(false);

        $this->parser = new Parser($config);
    }

    /**
     * ParserTest TearDown
     *
     * @return void
     */
    public function tearDown(): void
    {
        parent::tearDown();

        // remove the dummy sqlite database;
        if (file_exists(__DIR__ . '/../memory')) {
            unlink(__DIR__ . '/../memory');
        }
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
     * Test dump lengthy string.
     *
     * @return void
     */
    public function testDumpLengthyString(): void
    {
        foreach ([
            file_get_contents(__DIR__ . "/input/long.txt"),
            file_get_contents(__DIR__ . "/input/test.html"),
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                file_get_contents(__DIR__ . "/results/long.txt"),
                file_get_contents(__DIR__ . "/results/test.html.txt"),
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
                'Binary Data (6) => "0x000102030405"',
                'Binary Data (4) => "0xfffefdfc"',
                'Binary Data (5) => "0x89504e471a"',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump different numeric bases.
     *
     * @return void
     */
    public function testDumpDifferentNumericBases(): void
    {
        foreach ([
            '0b101010',
            '0b11110000',
            '0B10000001',

            '0o755',
            '0o644',
            '0O777',

            '0x1A2B3C',
            '0xFF00AA',
            '0XDEADBEEF',
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'Binary (8) => "0b101010"',
                'Binary (10) => "0b11110000"',
                'Binary (10) => "0B10000001"',
                'Octal (5) => "0o755"',
                'Octal (5) => "0o644"',
                'Octal (5) => "0O777"',
                'Hexadecimal (8) => "0x1A2B3C"',
                'Hexadecimal (8) => "0xFF00AA"',
                'Hexadecimal (10) => "0XDEADBEEF"',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump Base64.
     *
     * @return void
     */
    public function testDumpBase64(): void
    {
        foreach ([
            'SGVsbG8gV29ybGQ=',                   // Hello World
            'V2VsY29tZSB0byBTaWdtYVBIUA==',       // Welcome to SigmaPHP
            'VGhpcyBpcyBhIHRlc3Qgc3RyaW5n',       // This is a test string
            'UGhQIGlzIGEgcG9wdWxhciBsYW5ndWFnZQ==', // PHP is a popular language
            'QmFzZTY0IGVuY29kaW5nIGluIFBIUA==',   // Base64 encoding in PHP
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'Base64 (16) => "SGVsbG8gV29ybGQ="',
                'Base64 (28) => "V2VsY29tZSB0byBTaWdtYVBIUA=="',
                'Base64 (28) => "VGhpcyBpcyBhIHRlc3Qgc3RyaW5n"',
                'Base64 (36) => "UGhQIGlzIGEgcG9wdWxhciBsYW5ndWFnZQ=="',
                'Base64 (32) => "QmFzZTY0IGVuY29kaW5nIGluIFBIUA=="',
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
        foreach ([
            true,
            false,
            TRUE,
            FALSE,
            1 === 1,
            1 === 2,
            is_bool(true),
            is_bool(0),
            (bool) 1,
            (bool) 0,
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'boolean => true',
                'boolean => false',
                'boolean => true',
                'boolean => false',
                'boolean => true',
                'boolean => false',
                'boolean => true',
                'boolean => false',
                'boolean => true',
                'boolean => false',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump nullable.
     *
     * @return void
     */
    public function testDumpNullable(): void
    {
        foreach ([
            null,
            NULL,
            $undefined ?? null,
            $value ?? null,
            $array['missing'] ?? null,
            $object->missing ?? null,
            filter_var('invalid', FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE),
            $nullableValue = null,
            $nullableValue,
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'NULL',
                'NULL',
                'NULL',
                'NULL',
                'NULL',
                'NULL',
                'NULL',
                'NULL',
                'NULL',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump URL.
     *
     * @return void
     */
    public function testDumpURL(): void
    {
        foreach ([
            'https://api.example.com/v1/users?page=2&limit=5',
            'http://localhost:8080/api/products',
            'https://www.example.co.uk/blog/2026/php-updates',
            'https://user:password@example.com/dashboard',
            'https://example.com/search?q=php+x&sort=latest',
            'https://cdn.example.com/img/logo.png?v=2.1',
            'https://api.com/v2/order/3?include=items,status',
            'ftp://files.example.com/backups/database.sql',
            'https://sub.example.com:8443/api/v1/auth/login',
            'https://example.com/path/to/resource#section-2',
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'URL (47) => "https://api.example.com/v1/users?page=2&limit=5"',
                'URL (34) => "http://localhost:8080/api/products"',
                'URL (47) => "https://www.example.co.uk/blog/2026/php-updates"',
                'URL (43) => "https://user:password@example.com/dashboard"',
                'URL (46) => "https://example.com/search?q=php+x&sort=latest"',
                'URL (42) => "https://cdn.example.com/img/logo.png?v=2.1"',
                'URL (47) => "https://api.com/v2/order/3?include=items,status"',
                'URL (44) => "ftp://files.example.com/backups/database.sql"',
                'URL (46) => "https://sub.example.com:8443/api/v1/auth/login"',
                'URL (46) => "https://example.com/path/to/resource#section-2"',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump email.
     *
     * @return void
     */
    public function testDumpEmail(): void
    {
        foreach ([
            'john.doe@example.com',
            'jane_smith@company.org',
            'support+sales@example.co.uk',
            'admin@sub.domain.com',
            'first.last123@gmail.com',
            'user-name@my-company.net',
            'contact@company.io',
            'dev.team+alerts@service.org',
            'info@university.edu',
            'mohamed.yousef@enterprise.ae',
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'Email (20) => "john.doe@example.com"',
                'Email (22) => "jane_smith@company.org"',
                'Email (27) => "support+sales@example.co.uk"',
                'Email (20) => "admin@sub.domain.com"',
                'Email (23) => "first.last123@gmail.com"',
                'Email (24) => "user-name@my-company.net"',
                'Email (18) => "contact@company.io"',
                'Email (27) => "dev.team+alerts@service.org"',
                'Email (19) => "info@university.edu"',
                'Email (28) => "mohamed.yousef@enterprise.ae"',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump serializable.
     *
     * @return void
     */
    public function testDumpSerializable(): void
    {
        foreach ([
            serialize('Hello, World!'),
            serialize(12345),
            serialize(99.99),
            serialize(true),
            serialize(false),
            serialize(null),
            serialize(['name' => 'John', 'age' => 30]),
            serialize(['items' => [1, 2, 3], 'active' => true]),
            serialize(['user' => ['name' => 'Jane']]),
            serialize((object) ['id' => 1, 'name' => 'ali']),
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'Serializable (21) => "s:13:"Hello, World!";"',
                'Serializable (8) => "i:12345;"',
                'Serializable (8) => "d:99.99;"',
                'Serializable (4) => "b:1;"',
                'string (4) => "b:0;"',
                'Serializable (2) => "N;"',
                'Serializable (43) =>' .
                ' "a:2:{s:4:"name";s:4:"John";s:3:"age";i:30;}"',
                'Serializable (65) =>' .
                    ' "a:2:{s:5:"items";a:3:{i:0;i:1;i:1;i:2;i:2;i:3;}s:6:' .
                    '"active";b:1;}"',
                'Serializable (45) =>' .
                    ' "a:1:{s:4:"user";a:1:{s:4:"name";s:4:"Jane";}}"',
                'Serializable (53) =>' .
                    ' "O:8:"stdClass":2:{s:2:"id";i:1;s:4:"name";s:3:"ali";}"',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump regex.
     *
     * @return void
     */
    public function testDumpRegex(): void
    {
        foreach ([
            '/^[a-zA-Z]+$/',
            '/^\d{4}-\d{2}-\d{2}$/',
            '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
            '/^https?:\/\/[^\s]+$/',
            '/^[a-zA-Z0-9_-]{3,16}$/m',
            '/^\+?[0-9]{10,15}$/',
            '/^[A-Z]{2,3}\d{3,6}$/x',
            '/\b\d{1,2}\/\d{1,2}\/\d{4}\b/',
            '/<([a-z][a-z0-9]*)\b[^>]*>.*?<\/\1>/',
            '/^[a-f0-9-]{36}$/i',
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'RegExp (13) => /^[a-zA-Z]+$/',
                'RegExp (21) => /^\d{4}-\d{2}-\d{2}$/',
                'RegExp (50) =>' .
                    ' /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
                'RegExp (21) => /^https?:\/\/[^\s]+$/',
                'RegExp (24) => /^[a-zA-Z0-9_-]{3,16}$/m',
                'RegExp (19) => /^\+?[0-9]{10,15}$/',
                'RegExp (22) => /^[A-Z]{2,3}\d{3,6}$/x',
                'RegExp (29) => /\b\d{1,2}\/\d{1,2}\/\d{4}\b/',
                'RegExp (36) => /<([a-z][a-z0-9]*)\b[^>]*>.*?<\/\1>/',
                'RegExp (18) => /^[a-f0-9-]{36}$/i',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump datetime.
     *
     * @return void
     */
    public function testDumpDatetime(): void
    {
        foreach ([
            '2026-12-29',
            '2026-12-29 14:30:00',
            '2026-12-29T14:30:00',
            '2026-12-29T14:30:00+04:00',
            '2026-12-29T10:30:00Z',
            '29/12/2026',
            '12/29/2026 02:30 PM',
            'Tuesday, December 29, 2026',
            '2026-12-29 14:30:00.123456',
            '2026-12-29T14:30:00+04:00[Asia/Dubai]',
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'Date/Time (10) => "2026-12-29"',
                'Date/Time (19) => "2026-12-29 14:30:00"',
                'Date/Time (19) => "2026-12-29T14:30:00"',
                'Date/Time (25) => "2026-12-29T14:30:00+04:00"',
                'Date/Time (20) => "2026-12-29T10:30:00Z"',
                'Date/Time (10) => "29/12/2026"',
                'Date/Time (19) => "12/29/2026 02:30 PM"',
                'Date/Time (26) => "Tuesday, December 29, 2026"',
                'Date/Time (26) => "2026-12-29 14:30:00.123456"',
                'Date/Time (37) => "2026-12-29T14:30:00+04:00[Asia/Dubai]"',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump arrays.
     *
     * @return void
     */
    public function testDumpArrays(): void
    {
        foreach ([
            [
                'a' => [
                    1,
                    'b' => [
                        2,
                        3,
                        'c' => [
                            'd' => [4, 5],
                            6,
                        ],
                    ],
                ],
                [
                    'x' => [
                        'y' => [
                            7,
                            'z' => 8,
                        ],
                        9,
                    ],
                    'tail' => [
                        [10, 'k' => 11],
                    ],
                ],
            ],
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'array (2) => [',
                '    [a] array (2) => [',
                '        0 => 1',
                '        [b] array (3) => [',
                '            0 => 2',
                '            1 => 3',
                '            [c] array (2) => [',
                '                [d] array (2) => [',
                '                    0 => 4',
                '                    1 => 5',
                '                ]',
                '                0 => 6',
                '            ]',
                '        ]',
                '    ]',
                '    [0] array (2) => [',
                '        [x] array (2) => [',
                '            [y] array (2) => [',
                '                0 => 7',
                '                z => 8',
                '            ]',
                '            0 => 9',
                '        ]',
                '        [tail] array (1) => [',
                '            [0] array (2) => [',
                '                0 => 10',
                '                k => 11',
                '            ]',
                '        ]',
                '    ]',
                ']',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump resources.
     *
     * @return void
     */
    public function testDumpResources(): void
    {
        foreach ([
            fopen(__DIR__ . '/input/long.txt', 'r')
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'Resource id # => {',
                '    timed_out => false',
                '    blocked => true',
                '    eof => false',
                '    wrapper_type => "plainfile"',
                '    stream_type => "STDIO"',
                '    mode => "r"',
                '    unread_bytes => 0',
                '    seekable => true',
                '    uri => "' . __DIR__ . '/input/long.txt"',
                '    [options] array (0) => []',
                '}',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump objects, closures and anonymous classes.
     *
     * @return void
     */
    public function testDumpObjects(): void
    {
        foreach ([
            new class {
                public function __invoke(string $s): string { return trim($s); }
            },
            new class implements Stringable {
                public function __toString(): string { return 'item'; }
            },
            new class extends stdClass {
                private string $tag = 'anon';
            },
            function (string $s): string { return $s; },
            fn(string $s): string => strtoupper($s),
            strlen(...),
            new class {
                public int $count = 0;
            },
            (object) ['ok' => true],
            new ArrayObject([1, 2]),
            static function (): Generator { yield 1; },
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'object (class@anonymous) # (0) => {}',
                'object (class@anonymous) # (0) => {}',
                'object (class@anonymous) # (1) => {',
                '    tag (protected) => "anon"',
                '}',
                'object (Closure) # (1) => {',
                '    s => "required"',
                '}',
                'object (Closure) # (1) => {',
                '    s => "required"',
                '}',
                'object (Closure) # (1) => {',
                '    string => "required"',
                '}',
                'object (class@anonymous) # (1) => {',
                '    count => "(uninitialized) int"',
                '}',
                'object (stdClass) # (0) => {}',
                'object (ArrayObject) # (0) => {}',
                'object (Closure) # (0) => {}',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump mixed objects, closures, anonymous classes and arrays.
     *
     * @return void
     */
    public function testDumpMixed(): void
    {
        foreach ([
            [
                'a' => [
                    1,
                    'b' => [
                        2,
                        3,
                        'c' => [
                            'd' => [4, 5],
                            6,
                        ],
                    ],
                ],
                [
                    'x' => [
                        'y' => [
                            7,
                            'z' => 8,
                        ],
                        9,
                    ],
                    'tail' => [
                        [10, 'k' => 11],
                    ],
                ],
            ],
            [
                [
                    [
                        new class {
                            public function __invoke(string $s): string {
                                return trim($s);
                            }
                        },
                        [
                            new class implements Stringable {
                                public function __toString(): string {
                                    return 'nested-stringable';
                                }
                            },
                            [
                                function (string $s): string { return $s; },
                                [
                                    fn(string $s): string => strtoupper($s),
                                ],
                            ],
                        ],
                    ],
                    [
                        new class extends stdClass {
                            public string $tag = 'deep';
                        },
                        [
                            [
                                strlen(...),
                                new class {
                                    public int $count = 0;
                                },
                            ],
                            (object) ['ok' => true],
                        ],
                    ],
                ],
                [
                    [
                        new ArrayObject([1, 2]),
                        [
                            static function (): Generator {
                                yield 1;
                            },
                            [
                                new class {
                                    public function run(): string {
                                        return 'leaf';
                                    }
                                },
                            ],
                        ],
                    ],
                ],
            ]
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'array (2) => [',
                '    [a] array (2) => [',
                '        0 => 1',
                '        [b] array (3) => [',
                '            0 => 2',
                '            1 => 3',
                '            [c] array (2) => [',
                '                [d] array (2) => [',
                '                    0 => 4',
                '                    1 => 5',
                '                ]',
                '                0 => 6',
                '            ]',
                '        ]',
                '    ]',
                '    [0] array (2) => [',
                '        [x] array (2) => [',
                '            [y] array (2) => [',
                '                0 => 7',
                '                z => 8',
                '            ]',
                '            0 => 9',
                '        ]',
                '        [tail] array (1) => [',
                '            [0] array (2) => [',
                '                0 => 10',
                '                k => 11',
                '            ]',
                '        ]',
                '    ]',
                ']',
                'array (2) => [',
                '    [0] array (2) => [',
                '        [0] array (2) => [',
                '            [0] object (class@anonymous) # (0) => {}',
                '            [1] array (2) => [',
                '                [0] object (class@anonymous) # (0) => {}',
                '                [1] array (2) => [',
                '                    [0] object (Closure) # (1) => {',
                '                        s => "required"',
                '                    }',
                '                    [1] array (1) => [',
                '                        [0] object (Closure) # (1) => {',
                '                            s => "required"',
                '                        }',
                '                    ]',
                '                ]',
                '            ]',
                '        ]',
                '        [1] array (2) => [',
                '            [0] object (class@anonymous) # (1) => {',
                '                tag => "deep"',
                '            }',
                '            [1] array (2) => [',
                '                [0] array (2) => [',
                '                    [0] object (Closure) # (1) => {',
                '                        string => "required"',
                '                    }',
                '                    [1] object (class@anonymous)' .
                ' # (1) => {',
                '                        count => "(uninitialized) int"',
                '                    }',
                '                ]',
                '                [1] object (stdClass) # (0) => {}',
                '            ]',
                '        ]',
                '    ]',
                '    [1] array (1) => [',
                '        [0] array (2) => [',
                '            [0] object (ArrayObject) # (0) => {}',
                '            [1] array (2) => [',
                '                [0] object (Closure) # (0) => {}',
                '                [1] array (1) => [',
                '                    [0] object (class@anonymous)' .
                ' # (0) => {}',
                '                ]',
                '            ]',
                '        ]',
                '    ]',
                ']',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump classes.
     *
     * @return void
     */
    public function testDumpClasses(): void
    {
        foreach ([
            new Foo(),
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'object (Foo) # (7) => {',
                '    name => "(uninitialized) string"',
                '    age (protected) => 15',
                '    phone => "(uninitialized) int"',
                '    test => "(uninitialized) mixed"',
                '    arr (protected) => "(uninitialized) array"',
                '    bar => "(uninitialized) Bar"',
                '    [conn (protected)] object (PDO) # (0) => {}',
                '}',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump enums.
     *
     * @return void
     */
    public function testDumpEnums(): void
    {
        foreach ([
            (Week::Saturday),
        ] as $variable) {
            $this->parser->process($variable);
        }

        $this->assertSame(
            [
                'object (Week) # (1) => {',
                '    name => "Saturday"',
                '}',
            ],
            $this->parser->getOutput()
        );
    }

    /**
     * Test dump secrets.
     *
     * @return void
     */
    public function testDumpSecrets(): void
    {
        $config = new Config();
        $config->setHash(false);
        $config->setSecrets(['arr']);

        $parser = new Parser($config);

        $foo = ['arr' => ['secrets']];

        $bar = new Bar();
        $bar->arr = ['more secrets'];

        $parser->process($foo);
        $parser->process($bar);

        $this->assertSame(
            [
                'array (1) => [',
                '    arr => "*****"',
                ']',
                'object (Bar) # (1) => {',
                '    arr => "*****"',
                '}',
            ],
            $parser->getOutput()
        );
    }

    /**
     * Test parser will throw exception in case of circular references
     * was detected in objects.
     *
     * @return void
     */
    public function testParserThrowExceptionIfObjectsCircularReferences(): void
    {
        $this->expectException(\RuntimeException::class);

        $user = new User();
        $department = new Department();

        $user->department = $department;
        $department->manager = $user;

        $this->parser->process($user);
    }

    /**
     * Test parser will throw exception in case of circular references
     * was detected in arrays.
     *
     * @return void
     */
    public function testParserThrowExceptionIfArraysCircularReferences(): void
    {
        $this->expectException(\RuntimeException::class);

        $array = [];

        $array['self'] = &$array;

        $this->parser->process($array);
    }
}

/**
 * Testing Classes
 */
class Foo
{
    public string $name;
    private int $age = 15;
    public static int $phone;
    public mixed $test;
    private array $arr = [];
    const ID = '000';
    public Bar $bar;
    private $conn;

    public function __construct()
    {
        $this->conn = new \PDO('sqlite:memory');
    }

    public function sayHallo(string $name)
    {
        return "Hello $name";
    }
}

class Bar
{
    public array $arr;
}

enum Week
{
    case Saturday;
    case Sunday;
    case Monday;
    case Tuesday;
    case Wednesday;
    case Thursday;
    case Friday;
}

class User
{
    public ?Department $department = null;
}

class Department
{
    public ?User $manager = null;
}
