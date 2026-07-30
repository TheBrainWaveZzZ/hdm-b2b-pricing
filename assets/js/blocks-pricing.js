( function () {
	'use strict';

	var namespace = 'hdm_b2b_pricing';
	var unavailableClass = 'hdm-b2b-pricing-unavailable';
	var cartUnavailableClass = 'hdm-b2b-pricing-cart-unavailable';

	if (
		! window.wc ||
		! window.wc.blocksCheckout ||
		! window.wc.blocksCheckout.registerCheckoutFilters
	) {
		return;
	}

	function getExtensionData( extensions ) {
		return extensions && extensions[ namespace ]
			? extensions[ namespace ]
			: {};
	}

	function itemIsUnavailable( extensions ) {
		return getExtensionData( extensions ).pricing_status === 'unavailable';
	}

	function cartIsUnavailable( extensions ) {
		return getExtensionData( extensions ).pricing_status === 'unavailable';
	}

	function appendClassName( defaultValue ) {
		var classes = defaultValue ? defaultValue.split( /\s+/ ) : [];

		if ( classes.indexOf( unavailableClass ) === -1 ) {
			classes.push( unavailableClass );
		}

		return classes.join( ' ' ).trim();
	}

	window.wc.blocksCheckout.registerCheckoutFilters(
		'hdm-b2b-pricing',
		{
			cartItemClass: function ( defaultValue, extensions ) {
				return itemIsUnavailable( extensions )
					? appendClassName( defaultValue )
					: defaultValue;
			},
			itemName: function ( defaultValue, extensions ) {
				var data = getExtensionData( extensions );

				if ( data.pricing_status !== 'unavailable' || ! data.message ) {
					return defaultValue;
				}

				return defaultValue + ' — ' + data.message;
			},
			totalLabel: function ( defaultValue, extensions ) {
				var data = getExtensionData( extensions );

				return data.pricing_status === 'unavailable' && data.message
					? data.message
					: defaultValue;
			}
		}
	);

	function updateCartPresentationState() {
		if ( ! window.wp || ! window.wp.data ) {
			return;
		}

		var cartStore = window.wp.data.select( 'wc/store/cart' );
		var cart = cartStore && cartStore.getCartData
			? cartStore.getCartData()
			: null;
		var unavailable = cart && cartIsUnavailable( cart.extensions );

		document.body.classList.toggle( cartUnavailableClass, Boolean( unavailable ) );
	}

	if ( window.wp && window.wp.data ) {
		window.wp.data.subscribe( updateCartPresentationState );

		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', updateCartPresentationState );
		} else {
			updateCartPresentationState();
		}
	}
}() );
