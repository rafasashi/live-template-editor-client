<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Google Analytics and Google Ads conversions: a new account and a paid plan.
 *
 * A conversion is queued in the meta of the user when it happens, and sent by the first page with the
 * Google tags this user opens (see rew_analytics_events in REW_Scripts). The row is deleted before the
 * event is printed and only the request that deleted it prints it: a reload sends nothing.
 *
 * A new account is sent by the confirmation page of the registration form, in the browser which clicked
 * the ad: the link of the email can be opened in another one. The queue is used when that page has no tags.
 *
 * The Google Ads events need their constant: the label of the conversion in the account of GOOGLE_ADS_CODE,
 * or AW-id/label for another account. Without it only the GA4 event is sent:
 *
 *   GOOGLE_ADS_SIGNUP_CODE 	new account
 *   GOOGLE_ADS_PLAN_CODE 		paid plan
 */

class LTPLE_Client_Conversions {

	const SIGNUP 	= 'ltple_conversion_signup'; // queued sign-up
	const PLAN 		= 'ltple_conversion_plan'; 	// queued orders, one row each: plan key|time of the plan link
	const ORDERS 	= 'ltple_conversion_orders'; // every order ever queued, the return url can be opened again

	const RETRY_AFTER 	= 30; // seconds between two checks of an unpaid order
	const EXPIRE_AFTER 	= 2 * DAY_IN_SECONDS; // an order still unpaid is dropped

	var $parent;

	public function __construct( $parent ){

		$this->parent = $parent;

		add_filter('rew_analytics_ads_codes', array( $this, 'add_ads_codes' ));

		add_filter('rew_analytics_events', array( $this, 'add_events' ));
	}

	/**
	 * The shops have their own tracking
	 */

	private function is_enabled(){

		return !class_exists('WooCommerce');
	}

	private function get_ads_code( $constant ){

		$code = defined($constant) ? trim((string) constant($constant)) : '';

		if( $code !== '' && strpos($code,'/') === false && defined('GOOGLE_ADS_CODE') ){

			// label only: in the account of the site

			$code = explode('/',trim((string) GOOGLE_ADS_CODE))[0] . '/' . $code;
		}

		return preg_match('#^AW-\d+/[\w-]+$#',$code) ? $code : '';
	}

	/**
	 * The accounts are configured on every page, the click id of the ad is stored by the landing page
	 */

	public function add_ads_codes( $codes ){

		if( $this->is_enabled() ){

			foreach( array('GOOGLE_ADS_SIGNUP_CODE','GOOGLE_ADS_PLAN_CODE') as $constant ){

				if( $code = $this->get_ads_code($constant) ){

					$codes[] = $code;
				}
			}
		}

		return $codes;
	}

	public function queue_signup( $user_id ){

		if( $this->is_enabled() && is_numeric($user_id) ){

			update_user_meta($user_id,self::SIGNUP,time());
		}
	}

	/**
	 * Back from the payment gateway. The return url doesn't prove the payment: it is checked before sending
	 */

	public function queue_plan( $user_id, $plan_key, $time ){

		$row = $plan_key . '|' . intval($time);

		if( $this->is_enabled() && !in_array($row,get_user_meta($user_id,self::ORDERS),true) ){

			add_user_meta($user_id,self::ORDERS,$row);

			add_user_meta($user_id,self::PLAN,$row);
		}
	}

	/**
	 * Events of the current user, called while the Google tags of the page are printed
	 */

	public function add_events( $events ){

		$user_id = get_current_user_id();

		if( empty($user_id) || !$this->is_enabled() ) return $events;

		// new account

		$events = array_merge($events,$this->get_signup_events($user_id));

		// paid plans

		foreach( array_unique(get_user_meta($user_id,self::PLAN)) as $row ){

			list($plan_key,$time) = explode('|',$row);

			$lock = 'ltple_conv_' . $plan_key;

			if( get_transient($lock) ) continue;

			$order = $this->remote_get_order($plan_key);

			if( empty($order['paid']) ){

				if( time() - intval($time) > self::EXPIRE_AFTER ){

					delete_user_meta($user_id,self::PLAN,$row);
				}
				else{

					// the webhook of the gateway may be late: checked again by the next pages

					set_transient($lock,1,self::RETRY_AFTER);
				}

				continue;
			}

			if( !delete_user_meta($user_id,self::PLAN,$row) || floatval($order['value']) <= 0 ) continue;

			$payment = array(

				'transaction_id' 	=> (string) $order['id'],
				'value' 			=> floatval($order['value']),
				'currency' 			=> $order['currency'],
			);

			$events[] = $this->get_ga4_event('purchase',$payment + array(

				'items' => array( array(

					'item_id' 	=> (string) $order['plan_id'],
					'item_name' => $order['plan_name'],
					'price' 	=> floatval($order['value']),
					'quantity' 	=> 1,
				)),
			));

			if( $code = $this->get_ads_code('GOOGLE_ADS_PLAN_CODE') ){

				$events[] = array( 'conversion', array( 'send_to' => $code ) + $payment );
			}
		}

		return $events;
	}

	private function get_signup_events( $user_id ){

		$events = array();

		if( get_user_meta($user_id,self::SIGNUP,true) && delete_user_meta($user_id,self::SIGNUP) ){

			$events[] = $this->get_ga4_event('sign_up',array( 'method' => 'email' ));

			if( $code = $this->get_ads_code('GOOGLE_ADS_SIGNUP_CODE') ){

				$events[] = array( 'conversion', array(

					'send_to' 			=> $code,
					'transaction_id' 	=> 'signup-' . $user_id,
				));
			}
		}

		return $events;
	}

	/**
	 * Google tags of the confirmation page of the registration form, which has none: the login page
	 * doesn't run wp_head. Same conditions as REW_Scripts, otherwise the event stays in the queue
	 */

	public function print_signup( $user_id ){

		if( !$this->is_enabled() || !defined('GOOGLE_ANALYTICS_CODE') || empty(GOOGLE_ANALYTICS_CODE) ) return;

		if( defined('REW_DEV_ENV') && REW_DEV_ENV !== false && empty($_GET['ga']) ) return;

		$events = $this->get_signup_events($user_id);

		if( empty($events) ) return;

		$granted = array_fill_keys(array('analytics_storage','ad_storage','ad_user_data','ad_personalization'),'granted');

		$calls = array( array( 'consent', 'update', $granted ) );

		$ids = array( GOOGLE_ANALYTICS_CODE );

		if( $code = $this->get_ads_code('GOOGLE_ADS_SIGNUP_CODE') ){

			$ids[] = explode('/',$code)[0];
		}

		foreach( $ids as $id ){

			$calls[] = array( 'config', $id );
		}

		foreach( $events as $event ){

			$calls[] = array( 'event', $event[0], $event[1] );
		}

		echo '<script async src="' . esc_url('https://www.googletagmanager.com/gtag/js?id=' . GOOGLE_ANALYTICS_CODE) . '"></script>' . PHP_EOL;

		echo '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("js",new Date());';

		foreach( $calls as $call ){

			echo 'gtag(' . implode(',',array_map(function($arg){ return wp_json_encode($arg,JSON_HEX_TAG); },$call)) . ');';
		}

		echo '</script>' . PHP_EOL;
	}

	/**
	 * send_to: without it the event also goes to the Google Ads accounts of the page
	 */

	private function get_ga4_event( $name, $params ){

		return array( $name, array( 'send_to' => GOOGLE_ANALYTICS_CODE ) + $params );
	}

	/**
	 * The order as recorded by the server, which hears from the payment gateway
	 */

	public function remote_get_order( $plan_key, $timeout = 5 ){

		$response = wp_remote_get( add_query_arg( array(

			'order_key' => $this->parent->ltple_encrypt_str($plan_key),
			'_' 		=> time(),

		), $this->parent->server->url . '/' . rest_get_url_prefix() . '/ltple-subscription/v1/order' ), array(

			'timeout' => $timeout,
			'headers' => array( 'X-Forwarded-Server' => $_SERVER['HTTP_HOST'] ),
		));

		$body = json_decode(wp_remote_retrieve_body($response),true);

		if( empty($body['data']) ) return array();

		$order = json_decode((string) $this->parent->ltple_decrypt_str($body['data']),true);

		return is_array($order) ? $order : array();
	}
}
