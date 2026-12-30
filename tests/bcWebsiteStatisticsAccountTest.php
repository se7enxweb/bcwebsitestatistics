<?php
/**
 * Without a Google id of the site's own nothing is printed into a page, so nothing is sent, and one notice says so.
 * Needs no kernel and no database:
 *
 *   php vendor/bin/phpunit extension/bcwebsitestatistics/tests/bcWebsiteStatisticsAccountTest.php
 *
 *  WS-05 - The extension ships no id, in none of its two settings files
 *  WS-06 - Empty, only blanks, or missing: no output for page views and orders, and exactly one notice
 *  WS-07 - An id: the page has it in the address of the Google script and in data-bc-ga-id, without a notice
 *  WS-08 - Urchin=disabled, or the statistics switched off: no output and no notice
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/autoloads/bcwebsitestatisticsoperators.php';

class bcWebsiteStatisticsAccountTest extends TestCase
{
    protected function setUp(): void
    {
        BCWebsiteStatisticsOperators::$NoticeWritten = false;
    }

    /** The operators with settings from an array; notices are collected. */
    private static function operators( array $changes, array $without = array() )
    {
        $values = array_diff_key( $changes + array(
            'PageSubmit' => 'enabled', 'OrderSubmit' => 'disabled', 'Urchin' => '', 'HostName' => 'disabled', 'ShopName' => 'shop',
            'Script' => 'http://example.com/a.js', 'SecureScript' => 'https://example.com/a.js', 'SecureTagManagerScript' => 'https://example.com/tag'
        ), array_flip( $without ) );
        $ini = new class( $values )
        {
            public $values;
            public function __construct( $values ) { $this->values = $values; }
            public function hasVariable( $block, $name ) { return isset( $this->values[$name] ); }
            public function variable( $block, $name )
            {
                if ( !isset( $this->values[$name] ) ) { throw new LogicException( "$name was read although it is missing" ); }
                return $this->values[$name];
            }
        };
        return new class( $ini ) extends BCWebsiteStatisticsOperators
        {
            public $notices = array();
            private $ini;
            public function __construct( $ini ) { parent::__construct(); $this->ini = $ini; }
            protected function settings() { return $this->ini; }
            protected function orderSettings() { return $this->ini; }
            protected function notice( $text ) { $this->notices[] = $text; }
            protected function designURL( $tpl, $path ) { return '/design/' . $path; }
        };
    }

    /** WS-05 */
    public function testNoIdIsShipped()
    {
        foreach ( array( 'bcwebsitestatistics.ini', 'bcwebsitestatistics.ini.append.php' ) as $file )
        {
            $text = (string)file_get_contents( dirname( __DIR__ ) . '/settings/' . $file );
            $this->assertMatchesRegularExpression( '/^Urchin=\r?$/m', $text, $file );
            $this->assertDoesNotMatchRegularExpression( '/\b(G-(?!X+\b)[A-Z0-9]{6,}|UA-\d+-\d+)\b/', $text, $file );
        }
    }

    public static function noId(): array
    {
        return array(
            'empty' => array( array( 'Urchin' => '' ), array() ),
            'blanks' => array( array( 'Urchin' => '  ' ), array() ),
            'missing' => array( array(), array( 'Urchin' ) ),
            'empty, orders on' => array( array( 'Urchin' => '', 'OrderSubmit' => 'enabled' ), array() ),
        );
    }

    /**
     * WS-06
     * @dataProvider noId
     */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'noId' )]
    public function testWithoutAnIdNothingIsSentAndOneNoticeIsWritten( array $changes, array $without )
    {
        $operators = self::operators( $changes, $without );
        $this->assertFalse( $operators->bc_ga_urchin() );
        $this->assertFalse( $operators->bc_ga_urchin() );
        $this->assertFalse( $operators->bc_ga_urchinOrder( null ) );
        $this->assertCount( 1, $operators->notices );
        $this->assertStringContainsString( 'no Google id is set', $operators->notices[0] );
    }

    /** WS-07 */
    public function testWithAnIdThePageHasIt()
    {
        $operators = self::operators( array( 'Urchin' => 'G-TEST000001' ) );
        $this->assertSame( "\n" . '<script async src="https://example.com/tag?id=G-TEST000001"></script>'
            . '<script src="/design/javascript/bcwebsitestatistics_gtag.js" data-bc-ga-id="G-TEST000001"></script>', $operators->bc_ga_urchin() );
        $this->assertSame( array(), $operators->notices );
    }

    public static function off(): array
    {
        return array(
            'the id is "disabled"' => array( array( 'Urchin' => 'disabled' ) ),
            'an id, but page views and orders are off' => array( array( 'Urchin' => 'G-TEST000001', 'PageSubmit' => 'disabled' ) ),
            'no id, page views and orders are off' => array( array( 'PageSubmit' => 'disabled' ) ),
        );
    }

    /**
     * WS-08
     * @dataProvider off
     */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'off' )]
    public function testSwitchedOffIsSilent( array $changes )
    {
        $operators = self::operators( $changes );
        $this->assertFalse( $operators->bc_ga_urchin() );
        $this->assertFalse( $operators->bc_ga_urchinOrder( null ) );
        $this->assertSame( array(), $operators->notices );
    }
}
