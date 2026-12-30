<?php
/**
 * The address of an order is read from the XML the shop account handler stored, with PHP's own DOM extension.
 * Needs no kernel and no database:
 *
 *   php vendor/bin/phpunit extension/bcwebsitestatistics/tests/bcWebsiteStatisticsOrderDataTest.php
 *
 *  WS-09 - A value of the address, also with umlauts, entities and nested elements
 *  WS-10 - A missing element, empty data and data that is no XML: false, without a warning
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/autoloads/bcwebsitestatisticsoperators.php';

class bcWebsiteStatisticsOrderDataTest extends TestCase
{
    const XML = '<?xml version="1.0" encoding="UTF-8"?><shop_account><city>Köln &amp; &lt;b&gt;</city><address><state>NW</state></address><country/></shop_account>';

    private static function value( $name, $data )
    {
        $operators = new BCWebsiteStatisticsOperators();
        return $operators->bc_ga_xmlAttributeValue( $name, $data );
    }

    /** WS-09 */
    public function testValueOfTheAddress()
    {
        $this->assertSame( 'Köln & <b>', self::value( 'city', self::XML ) );
        $this->assertSame( 'NW', self::value( 'state', self::XML ) );
        $this->assertSame( '', self::value( 'country', self::XML ) );
    }

    /** WS-10 */
    public function testNoValue()
    {
        $this->assertFalse( self::value( 'zip', self::XML ) );
        $this->assertFalse( self::value( 'city', '' ) );
        $this->assertFalse( self::value( 'city', null ) );
        $this->assertFalse( self::value( 'city', 'no XML <' ) );
        $this->assertSame( array(), libxml_get_errors() );
    }
}
