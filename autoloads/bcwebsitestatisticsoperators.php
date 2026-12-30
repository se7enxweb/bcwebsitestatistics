<?php
//
// Created on: <14-May-2007 04:02:00 gb>
//
// Copyright (C) 2001-2007 Brookins Consulting. All rights reserved.
//
// This file may be distributed and/or modified under the terms of the
// "GNU General Public License" version 2 or greater as published by the Free
// Software Foundation and appearing in the file LICENSE.GPL included in
// the packaging of this file.
//
// This file is provided AS IS with NO WARRANTY OF ANY KIND, INCLUDING
// THE WARRANTY OF DESIGN, MERCHANTABILITY AND FITNESS FOR A PARTICULAR
// PURPOSE.
//
// The "GNU General Public License" (GPL) is available at
// http://www.gnu.org/copyleft/gpl.html.
//
// Contact licence@brookinsconsulting.com if any conditions of
// this licencing isn't clear to you.
//

//include_once( "lib/ezutils/classes/ezini.php" );

/*!
  \class BCWebsiteStatisticsOperators bcwebsitestatisticsoperators.php
  \brief BCWebsiteStatistics Operators class. These operators provide for simple operators which may be installed into templates to provide client side javascript dependancies needed to enable eZ Publish to report pageview and webshop order statistics. This class is used and provided by the bcwebsitestatistics extension
  \note Only the operators required to be installed into your pagelayout.tpl for page and order tracking are 'bc_ga_urchin', 'bc_ga_urchinHeader'. The rest of the dependancies are handled internaly.
*/
class BCWebsiteStatisticsOperators
{
    /*!
     * Constructor
     *
     * \brief BCWebsiteStatisticsOperators Constructor
     * Sets the class variable 'Operators' which contains an array of available operators names.
     * Sets the class variable 'Debug' to false.
    */
    function __construct()
    {
        $this->Operators = array( 'bc_ga_urchin', 'bc_ga_urchinOrder', 'bc_ga_xmlAttributeValue', 'bc_ga_jsEscapedString', 'bc_ga_formatNumericDecimal', 'bc_ga_script_url' );
        $this->Debug = false;
    }

    /*!
     * \return The operators provided in this class.
    */
    function &operatorList()
    {
        return $this->Operators;
    }

    /*!
     * \return true to the template engine that the parameter list
     * exists per operator type, this is needed for operator classes
     * that have multiple operators.
    */
    function namedParameterPerOperator()
    {
        return true;
    }

    /*!
     * \return A array of named parameters, this allows for easier retrieval
     * of operator parameters. This also requires the function modify() has an extra
     * parameter called $named_params.
     *
     * The position of each element (starts at 0) represents the position of the original
     * sequenced parameters. The key of the element is used as parameter name, while the
     * contents define the type and requirements.
     *
     * The keys of each element content is:
     * * type - defines the type of parameter allowed
     * * required - boolean which says if the parameter is required or not, if missing
     * and required an error is displayed
     * * default - the default value if the parameter is missing
    */
    function namedParameterList()
    {
        return array( 'bc_ga_urchinOrder' => array( 'order' => array( 'type' => 'array', 'required' => true, 'default' => false )
                                             ),

                      'bc_ga_xmlAttributeValue' => array( 'name' => array( 'type' => 'string', 'required' => true, 'default' => false ),
                                                    'data' => array( 'type' => 'string', 'required' => true, 'default' => false )
                                             ),

                      'bc_ga_jsEscapedString' =>  array( 'string' => array( 'type' => 'string',
                                                   'required' => true,
                                                   'default' => '' )
                                              ),

                      'bc_ga_formatNumericDecimal' => array( 'number' => array( 'type' => 'string',
                                                       'required' => true,
                                                       'default' => '' ),
                                                       'places' => array( 'type' => 'string',
                                                       'required' => true,
                                                       'default' => '' )
                                              )
                      );
    }

    /*!
     * \brief Also checks operator names, and calls the appropriate functions and arguments.
     * \return Returned results of requested executed operator(s).
    */
    function modify( &$tpl, &$operatorName, &$operatorParameters, &$rootNamespace,
                     &$currentNamespace, &$operatorValue, &$namedParameters )
    {
        switch ( $operatorName )
        {
            case 'bc_ga_urchin':
            {
                $operatorValue = $this->bc_ga_urchin( $tpl );
            }
            break;

            case 'bc_ga_script_url':
            {
                $operatorValue = $this->bc_ga_script_url( $operatorValue );
            }
            break;

            case 'bc_ga_urchinOrder':
            {
                $operatorValue = $this->bc_ga_urchinOrder( $namedParameters['order'] );
            }
            break;

            case 'bc_ga_xmlAttributeValue':
            {
                $operatorValue = $this->bc_ga_xmlAttributeValue( $namedParameters['name'], $namedParameters['data'] );
            }
            break;

            case 'bc_ga_jsEscapedString':
            {
                $operatorValue = $this->bc_ga_jsEscapedString( $namedParameters['string'] );
            }
            break;

            case 'bc_ga_formatNumericDecimal':
            {
                $operatorValue = $this->bc_ga_formatNumericDecimal( $namedParameters['number'], $namedParameters['places'] );
            }
            break;
        }
    }

    /*!
     * \public
     * \static
     * \brief Primary BC Website Statistics template operator
     * \see bc_ga_urchinOrder
     * \return bc_ga_urchin html javascript script dependancies and javascript method call with account settings.
     * \note The operator 'bc_ga_urchin' is implimented in the template override, pagelayout.tpl.
     * \note This operator is required to be installed in the html head of your pagelayout.tpl template override.
     * A typical usage:
     * \code {'false'|bc_ga_urchin()}
     * \endcode
    */
    function bc_ga_urchin( $tpl = null )
    {
        // Settings
        $ini = $this->settings();
        $page_submit = $ini->variable( 'BCWebsiteStatisticsSettings', 'PageSubmit');
        $order_submit = $ini->variable( 'BCWebsiteStatisticsSettings', 'OrderSubmit');
        $uacct = $this->accountId( $ini, $page_submit == 'enabled' || $order_submit == 'enabled' );
        $udn = $ini->variable( 'BCWebsiteStatisticsSettings', 'HostName');
        $insecure_script_url = $ini->variable( 'BCWebsiteStatisticsSettings', 'Script');
        $secure_script_url = $ini->variable( 'BCWebsiteStatisticsSettings', 'SecureScript');
        $secure_tag_manager_script_url = $ini->variable( 'BCWebsiteStatisticsSettings', 'SecureTagManagerScript');

        if( isset( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] == "on" )
        {
            $script_url = $secure_script_url;
        }
        else
        {
            $script_url = $insecure_script_url;
        }

        $ret = false;

        // Checks
        if( $page_submit == 'enabled' and $uacct !== false and isset( $script_url ) )
        {
          if( $secure_tag_manager_script_url != '' )
          {
               $ret .= "\n".'<script async src="'. $secure_tag_manager_script_url .'?id='. $uacct .'"></script>';
          }
	  else
          {
               $ret .= "\n".'<script src="'. "$script_url". '"></script>'."\n";
          }

          // gtag() and its configuration are a file (javascript/bcwebsitestatistics_gtag.js) that reads the account
          // and the host name from its data attributes, so the page needs no inline script
          $ret .= '<script src="' . $this->designURL( $tpl, 'javascript/bcwebsitestatistics_gtag.js' ) . '"'
                . ' data-bc-ga-id="' . htmlspecialchars( $uacct, ENT_QUOTES, 'UTF-8' ) . '"';
          if ( $udn != 'disabled' )
          {
            $ret .= ' data-bc-ga-udn="' . htmlspecialchars( $udn, ENT_QUOTES, 'UTF-8' ) . '"';
          }
          $ret .= '></script>';
        }

        // Checks
        if( $order_submit == 'enabled' and $uacct !== false )
        {
          // Add hook to detect the template override of pagelayout.tpl
          include_once( 'kernel/common/eztemplatedesignresource.php' );
          $res = eZTemplateDesignResource::instance();

          // Workflow sets the key variable: $res->setKeys( array( array( 'bcwebsitestatistics', '1' ) ) );
          $keys = $res->keys();

          // If you wish to view the keys,
	  // echo "<h1>"; print_r( $keys ); echo "</h1>";
/*
          if ( array_key_exists( 'bcwebsitestatistics', $keys ) ) {
	      $ret .= "\n".'<meta http-equiv="Content-Script-Type" content="text/javascript">'."\n".'<script type="text/javascript" language="Javascript">if( !window.loaders ) { window.loaders = new Array(0); } if( window.onload ) { window.loaders.push(window.onload); } window.onload = function() { for(var i=0; i <  window.loaders.length; i++) { var func = window.loaders[i]; func(); } urchinTracker(); __utmSetTrans(); }</script>';
          }
          else
          {
	      $ret .= "\n".'<script type="text/javascript" language="Javascript">if( !window.loaders ) { window.loaders = new Array(0); } if( window.onload ) { window.loaders.push(window.onload); } window.onload = function() { for(var i=0; i <  window.loaders.length; i++) { var func = window.loaders[i]; func(); } urchinTracker(); }</script>';
          }
	  */
        }
        else
        {
//	      $ret .= "\n".'<script type="text/javascript" language="Javascript">if( !window.loaders ) { window.loaders = new Array(0); } if( window.onload ) { window.loaders.push(window.onload); } window.onload = function() { for(var i=0; i <  window.loaders.length; i++) { var func = window.loaders[i]; func(); } urchinTracker(); }</script>';
        }

        return $ret;
    }

    /*!
     * \public
     * \static
     * \brief The operator 'bc_ga_xmlAttributeValue' is implimented in the method 'bc_ga_urchinOrder'.
     * \param name string (name of xml attribute)
     * \param data string (xml string)
     * \param ret false (default return value)
     * \param debug false (not used)
     * \return A string. The string contents of an xml attribute.
     * \note Used to fetch the value of the xml attributes of the template variable containing the order's shopaccounthandler customer address information in xml.
     * A typical usage:
     * \code {def $s=bc_ga_xmlAttributeValue( 'country', $xml_string )}
     * \endcode
    */
    function bc_ga_xmlAttributeValue( $name = false, $data = false, $ret = false, $debug = false )
    {
        // given string $data, will return the text string content of the $name attribute content of a given valid xml document.
        if ( $debug )
            ezDebug::writeNotice( $name, 'bc_ga_xmlAttributeValue:name' );

        $xmlDoc = $data;

        // print_r($data);
        if ( $debug )
            ezDebug::writeNotice( $data, 'bc_ga_xmlAttributeValue:data' );

        // continue only with content
        if( $xmlDoc != null and $name != null )
        {
            // DOMDocument, like the kernel's own shop account handlers; data that is no XML gives false
            $string = false;
            $errors = libxml_use_internal_errors( true );
            $dom = new DOMDocument( '1.0', 'utf-8' );
            if ( $dom->loadXML( $xmlDoc, LIBXML_NONET ) )
            {
                $element = $dom->getElementsByTagName( "$name" )->item( 0 );
                if ( $element )
                {
                    $string = $element->textContent;
                }
            }
            libxml_clear_errors();
            libxml_use_internal_errors( $errors );
            $ret = $string;
        }

        if ( $debug )
            ezDebug::writeNotice( $ret, 'bc_ga_xmlAttributeValue:ret' );

        return $ret;
    }

    /*!
     * \public
     * \static
     * \brief The operator 'bc_ga_jsEscapedString' is implimented in the method 'bc_ga_urchinOrder'. 
     * \param s string
     * \return An escaped string
     * \note A string with htmlcharacters and other special characters escaped; a string safe for use by javascript. Escaped Characters: , '
     * A typical usage:
     * \code {def $s=bc_ga_jsEscapedString( $text_string )}
     * \endcode
    */
    function bc_ga_jsEscapedString( $s )
    {
        $ret = false;
        if( $s )
        {
          // $t = addcslashes( $s, '\'\\"'."\n\r" );
          // $t = addcslashes( $s, '\'\\"'."\n\r" );
          $e = str_replace("'", "\'", $s);
          $e = str_replace('"', "'+String.fromCharCode(34)+'", $e);
          $ret = $e;
        }

        /* if ( $debug )
            ezDebug::writeNotice( $e, 'bc_ga_jsEscapedString:ret' ); */

        return $ret;
    }

    /*!
     * \public
     * \static
     * \brief The operator 'bc_ga_formatNumericDecimal' is implimented in the method 'bc_ga_urchinOrder'. 
     * \param n numeric (to format)
     * \param p numeric (of decimal place control) 
     * \return A number rounded with decimal place control
     * A typical usage:
     * \code {def $s=bc_ga_formatNumericDecimal( $number )}
     * \endcode
    */
    function bc_ga_formatNumericDecimal( $n, $p=2 )
    {
        $ret = false;
        if( $n or $n == 0 )
        {
            // $r = round( $n, $p );
            $r = number_format($n, 2, '.', '');
            if( $r == '' or $r == 0 or $r == 0.00 )
            {
                $r = '0.00';
            }
            $ret = $r;
        }
        return $ret;
    }

    /*!
     * \public
     * \static
     * \brief Secondary BC Website Statistics template operator
     * \param order An eZOrder object argument. Required.
     * \return bc_ga_urchinOrder javascript method call with account settings
     * \note The operator 'bc_ga_urchinOrder' is implimented in the template override, order.tpl
     * \note The operator bc_ga_urchinHeader is required by the bc_ga_urchinOrder operator.
     * \see bc_ga_urchinHeader
     * A typical usage:
     * \code {'false'|bc_ga_urchinOrder( $order_object )}
     * \endcode
    */
    function bc_ga_urchinOrder( $order )
    {
        $ret = false;

        // Settings
        $ini = $this->orderSettings();

        $submit = $ini->variable( 'BCWebsiteStatisticsSettings', 'PageSubmit');
        $uacct = $this->accountId( $ini, $submit == 'enabled' );
        $udn = $ini->variable( 'BCWebsiteStatisticsSettings', 'HostName');
        $script_url = $ini->variable( 'BCWebsiteStatisticsSettings', 'Script');
        $shop_name = $ini->variable( 'BCWebsiteStatisticsSettings', 'ShopName');

        // Checks
        if( $submit == 'enabled' and $uacct !== false and isset( $script_url ) )
        {
            include_once( 'kernel/classes/ezorder.php' );

            $order_id = $order->ID;
            $order = new eZOrder( $order_id );
            // print_r( $order );

            $ret = '<form style="display:none;" name="utmform">';

            // Fetch Order Total
            $np_order_subtotal_price_ex_vat = $this->bc_ga_formatNumericDecimal( $order->totalExVAT() );
            $np_order_subtotal_price_inc_vat = $this->bc_ga_formatNumericDecimal( $order->totalIncVAT() );
            $np_order_subtotal_price_vat_sub = $np_order_subtotal_price_inc_vat - $np_order_subtotal_price_ex_vat;
            $np_order_subtotal_price_vat = $this->bc_ga_formatNumericDecimal( $np_order_subtotal_price_vat_sub );

            $data = 'UTM:T|'."$order->OrderNr|$shop_name|$np_order_subtotal_price_ex_vat|$np_order_subtotal_price_vat|";

            // Fetch Shipping Total
            foreach( $order->orderItems() as $order_item )
            {
                $np_order_item_price_inc_vat = $this->bc_ga_formatNumericDecimal( $order_item->Price );
                $data .= "$np_order_item_price_inc_vat";
            }

            $user_city = $this->bc_ga_xmlAttributeValue( 'city', $order->DataText1 );
            $user_state = $this->bc_ga_xmlAttributeValue( 'state', $order->DataText1 );
            $user_country = $this->bc_ga_xmlAttributeValue( 'country', $order->DataText1 );
            $data .= "|$user_city|$user_state|$user_country\n";

            // Fetch Product Item Total
            foreach( $order->productItems() as $product_item )
            {
                $np_product_item_price_inc_vat = $this->bc_ga_formatNumericDecimal( $product_item['price_inc_vat'] );
                $product_item_node_id = $product_item['node_id'];
                $product_item_name = $product_item['object_name'];
                $product_item_count = $product_item['item_count'];

                // $product_item->item_object->contentobject->main_node->parent->name
                $item_object = $product_item['item_object'];
                $co = $item_object->contentObject();
                $main_node = $co->mainNode();
                $parent_co = $main_node->fetchParent();
                $product_item_parent_name = $parent_co->Name;

                $data .= 'UTM:I|'."$order->OrderNr|$product_item_node_id|$product_item_name|$product_item_parent_name|$np_product_item_price_inc_vat|$product_item_count";
            }

            // names and addresses are text: the textarea shows and sends them exactly as they were entered
            $ret .= '<textarea id="utmtrans">' . htmlspecialchars( $data, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8' ) . '</textarea>';
            $ret .= '</form>';
        }

        /*
        if ( $debug )
            ezDebug::writeNotice( $ret, 'bc_ga_urchinOrder:ret' ); */

        return $ret;
    }

    /*!
     * \public
     * \brief The URL of a script file with the given code, for code that comes from content (such as the footer script
     * of the site's design object) and was printed into the page inline before. A page then needs no inline script,
     * so it works under a Content Security Policy without 'unsafe-inline'.
     * The file is named after a hash of the code, in the public cache directory beside ezjscore's packed files, and
     * written once: the same code gives the same URL. Uses ezjscore's own generatedContentURL() where the
     * installation has it.
     * \return string the URL, HTML-escaped, or false for empty code or when the file cannot be stored
     * A typical usage:
     * \code <script src="{$code|bc_ga_script_url()}"></script>
     * \endcode
    */
    function bc_ga_script_url( $code )
    {
        if ( !is_string( $code ) || trim( $code ) === '' )
        {
            return false;
        }
        if ( class_exists( 'ezjscPacker' ) && method_exists( 'ezjscPacker', 'generatedContentURL' ) )
        {
            return ezjscPacker::generatedContentURL( $code, '.js' );
        }
        $path = eZSys::cacheDirectory() . '/public/javascript/bcwebsitestatistics_' . md5( $code ) . '.js';
        $handler = eZClusterFileHandler::instance( $path );
        if ( !$handler->fileExists( $path ) )
        {
            $handler->fileStoreContents( $path, $code, 'bcwebsitestatistics', 'text/javascript' );
            if ( !$handler->fileExists( $path ) )
            {
                return false;
            }
        }
        return htmlspecialchars( eZSys::wwwDir() . '/' . $path, ENT_COMPAT, 'UTF-8' );
    }

    /*!
     * \brief The Google id of the site (bcwebsitestatistics.ini [BCWebsiteStatisticsSettings] Urchin).
     * Without an id nothing is printed, so nothing is sent. An empty or missing id is reported once as a notice;
     * Urchin=disabled is a decision and is not reported.
     * \param ini the settings
     * \param wanted false when the settings switch the statistics off anyway: then there is no notice
     * \return string the id, or false when there is none
    */
    function accountId( $ini, $wanted = true )
    {
        $id = $ini->hasVariable( 'BCWebsiteStatisticsSettings', 'Urchin' ) ? $ini->variable( 'BCWebsiteStatisticsSettings', 'Urchin' ) : '';
        $id = is_string( $id ) ? trim( $id ) : '';
        if ( $id === 'disabled' )
        {
            return false;
        }
        if ( $id === '' )
        {
            if ( $wanted && !self::$NoticeWritten )
            {
                self::$NoticeWritten = true;
                $this->notice( 'No statistics are sent: no Google id is set. Set Urchin in the block [BCWebsiteStatisticsSettings] '
                             . 'of settings/override/bcwebsitestatistics.ini.append.php, or set Urchin=disabled.' );
            }
            return false;
        }
        return $id;
    }

    /// \return The settings for the page view statistics, of the current siteaccess
    protected function settings()
    {
        $siteaccessSpecificInIFile = new BCUsingOWMultisiteIni();
        return $siteaccessSpecificInIFile->getInstance( false, 'bcwebsitestatistics.ini' );
    }

    /// \return The settings for the order statistics
    protected function orderSettings()
    {
        return eZINI::instance( 'bcwebsitestatistics.ini' );
    }

    /// Writes a notice to the debug output
    protected function notice( $text )
    {
        eZDebug::writeNotice( $text, 'bcwebsitestatistics' );
    }

    /// \return The URL of a file of the design
    protected function designURL( $tpl, $path )
    {
        return eZURLOperator::eZDesign( $tpl, $path, 'bc_ga_urchin' );
    }

    /// \privatesection
    /// True when the notice about the missing id was written in this process
    static $NoticeWritten = false;

    /// \return The class variable 'Operators' which contains an array of available operators names.
    var $Operators;

    /// \privatesection
    /// \return The class variable 'Debug' to false.
    var $Debug;
}

?>