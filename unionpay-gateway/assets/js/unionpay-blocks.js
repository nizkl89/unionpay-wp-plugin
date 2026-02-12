/**
 * UnionPay Gateway - WooCommerce Blocks Integration
 * 银联支付 - WooCommerce Blocks 集成
 *
 * @package UnionPay_Gateway
 */

( function() {
    'use strict';

    const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
    const { getSetting } = window.wc.wcSettings;
    const { decodeEntities } = window.wp.htmlEntities;
    const { createElement } = window.wp.element;

    // Get settings from server
    const settings = getSetting( 'unionpay_data', {} );
    const defaultLabel = 'UnionPay (银联支付)';
    const label = decodeEntities( settings.title ) || defaultLabel;

    /**
     * Content component - displays description
     */
    const Content = function() {
        return decodeEntities( settings.description || '' );
    };

    /**
     * Label component - displays payment method name with icon
     */
    const Label = function( props ) {
        const { PaymentMethodLabel } = props.components;

        // Create icon element if icon URL exists
        var iconElement = null;
        if ( settings.icon ) {
            iconElement = createElement( 'img', {
                src: settings.icon,
                alt: label,
                style: {
                    height: '24px',
                    marginRight: '8px',
                    verticalAlign: 'middle'
                }
            } );
        }

        // Return label with icon
        return createElement(
            'span',
            { style: { display: 'flex', alignItems: 'center' } },
            iconElement,
            createElement( PaymentMethodLabel, { text: label } )
        );
    };

    /**
     * UnionPay payment method configuration
     */
    const unionpayPaymentMethod = {
        name: 'unionpay',
        label: createElement( Label, null ),
        content: createElement( Content, null ),
        edit: createElement( Content, null ),
        canMakePayment: function() {
            return true;
        },
        ariaLabel: label,
        supports: {
            features: settings.supports || [ 'products' ]
        }
    };

    // Register the payment method
    registerPaymentMethod( unionpayPaymentMethod );

} )();
