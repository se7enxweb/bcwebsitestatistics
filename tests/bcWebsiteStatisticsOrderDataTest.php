<?php
/**
 * The address of an order is read from the XML the shop account handler stored, with PHP's own DOM extension.
 * Needs no kernel and no database:
 *
 *   php vendor/bin/phpunit extension/bcwebsitestatistics/tests/bcWebsiteStatisticsOrderDataTest.php
 *
 *  WS-09 - A value of the address, also with umlauts, entities and nested elements
 *  WS-10 - A missing element, empty data and data that is no XML: false, without a warning
 *  WS-11 - The order page prints names and addresses as text: special characters are escaped, and read back they are unchanged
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

    /**
     * WS-11 - in a process of its own, with a small eZOrder in place of the kernel's
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState( false )]
    public function testTheOrderPagePrintsTextOnly()
    {
        $city = 'Köln </textarea><script>alert("1")</script> & \'Süd\'';
        $product = 'Bed & "Breakfast" <b>';
        $directory = sys_get_temp_dir() . '/bcwebsitestatistics-' . getmypid();
        mkdir( $directory . '/kernel/classes', 0700, true );
        $file = $directory . '/kernel/classes/ezorder.php';
        file_put_contents( $file, '<?php class eZOrder {
            public static $Address; public static $Items; public $OrderNr = 7; public $DataText1;
            public function __construct( $id ) { $this->DataText1 = self::$Address; }
            public function totalExVAT() { return 10; }
            public function totalIncVAT() { return 12; }
            public function orderItems() { return array(); }
            public function productItems() { return self::$Items; }
        }' );
        // The operator includes the file by its short name and has to find this one, not the kernel's
        set_include_path( $directory . PATH_SEPARATOR . get_include_path() );
        include_once 'kernel/classes/ezorder.php';

        $object = new class
        {
            public $Name = 'Rooms <i>';
            public function contentObject() { return $this; }
            public function mainNode() { return $this; }
            public function fetchParent() { return $this; }
        };
        eZOrder::$Address = '<shop_account><city>' . htmlspecialchars( $city, ENT_QUOTES, 'UTF-8' ) . '</city><state>NW</state><country>DE</country></shop_account>';
        eZOrder::$Items = array( array( 'price_inc_vat' => 12, 'node_id' => 5, 'object_name' => $product, 'item_count' => 1, 'item_object' => $object ) );
        $operators = new class extends BCWebsiteStatisticsOperators
        {
            protected function orderSettings()
            {
                return new class
                {
                    private $values = array( 'PageSubmit' => 'enabled', 'Urchin' => 'G-TEST000001', 'HostName' => 'disabled', 'Script' => 'http://example.com/a.js', 'ShopName' => 'shop' );
                    public function hasVariable( $block, $name ) { return isset( $this->values[$name] ); }
                    public function variable( $block, $name ) { return $this->values[$name]; }
                };
            }
        };
        $html = $operators->bc_ga_urchinOrder( (object)array( 'ID' => 1 ) );
        unlink( $file );
        rmdir( $directory . '/kernel/classes' );
        rmdir( $directory . '/kernel' );
        rmdir( $directory );

        $start = '<form style="display:none;" name="utmform"><textarea id="utmtrans">';
        $end = '</textarea></form>';
        $this->assertSame( $start, substr( $html, 0, strlen( $start ) ) );
        $this->assertSame( $end, substr( $html, -strlen( $end ) ) );
        $text = substr( $html, strlen( $start ), -strlen( $end ) );
        $this->assertDoesNotMatchRegularExpression( '/[<>"]/', $text );
        $this->assertStringContainsString( 'Köln &lt;/textarea&gt;&lt;script&gt;alert(&quot;1&quot;)&lt;/script&gt; &amp; \'Süd\'', $text );
        $this->assertSame( "UTM:T|7|shop|10.00|2.00||$city|NW|DE\nUTM:I|7|5|$product|Rooms <i>|12.00|1", htmlspecialchars_decode( $text, ENT_QUOTES ) );
    }
}
