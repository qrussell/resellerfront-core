<?php
/** Starting setups: the words, form, progress steps and examples a kind of business begins with. Everything can be changed afterwards. */
defined( 'ABSPATH' ) || exit;

/** Field: label, type, 'item' (asked for every item) or 'once', required, hint, choices. */
function wlrs_setups() {
	$phone   = array( __( 'Phone', 'resellerfront' ), 'tel', 'once', 0, '', array() );
	$company = array( __( 'Company', 'resellerfront' ), 'text', 'once', 0, '', array() );
	$address = array( __( 'Delivery address', 'resellerfront' ), 'address', 'once', 1, __( 'Street, city, state or region, and postal code.', 'resellerfront' ), array() );
	$s       = array(
		'products' => array(
			'name'     => __( 'Products', 'resellerfront' ),
			'about'    => __( 'Wholesale, distribution, print, made-to-order goods. Customers ask for a quote or place an order.', 'resellerfront' ),
			'cta'      => __( 'Request a quote', 'resellerfront' ),
			'headline' => __( 'Products from {reseller}', 'resellerfront' ),
			'intro'    => __( 'Browse the range, choose what you need, and get a quote for your order.', 'resellerfront' ),
			'catalog'  => __( 'Products', 'resellerfront' ),
			'prefix'   => 'Q-',
			'max'      => 10,
			'item'     => __( 'Product', 'resellerfront' ),
			'steps'    => __( "Choose your products\nAdd as many as you need to one request.\n\nGet your quote\nWe check stock and reply with a price.\n\nReceive your order\nFollow the progress on your own page.", 'resellerfront' ),
			'statuses' => __( "New | We have your request and will reply soon.\nQuoted | Your quote is ready.\nIn production | We are preparing your order.\nShipped | Your order is on its way.", 'resellerfront' ),
			'faq'      => __( "Can I order more than one product?\nYes. Add each one to the same request.\n\nHow do I follow my request?\nYou get an email with a link to your own page. It always shows the latest progress.", 'resellerfront' ),
			'fields'   => array(
				array( __( 'Product', 'resellerfront' ), 'item', 'item', 1, '', array() ),
				array( __( 'Quantity', 'resellerfront' ), 'number', 'item', 1, '', array() ),
				array( __( 'Size, color or other details', 'resellerfront' ), 'area', 'item', 0, '', array() ),
				$company, $phone, $address,
			),
			'groups'   => array( __( 'Popular', 'resellerfront' ) => array( __( 'Example product A', 'resellerfront' ), __( 'Example product B', 'resellerfront' ), __( 'Example product C', 'resellerfront' ) ) ),
			'page'     => array( __( 'How ordering works', 'resellerfront' ), __( "Choose the products you need and send one request for all of them. We check stock and send you a price.\n\nNothing is ordered until you accept the quote. After that, your own page shows the progress until the order arrives.", 'resellerfront' ) ),
		),
		'services' => array(
			'name'     => __( 'Services', 'resellerfront' ),
			'about'    => __( 'Agencies, consultants, installers, cleaning, marketing. Customers describe a job.', 'resellerfront' ),
			'cta'      => __( 'Start a project', 'resellerfront' ),
			'headline' => __( 'Work with {reseller}', 'resellerfront' ),
			'intro'    => __( 'Tell us what you need. We plan it, do it, and keep you up to date.', 'resellerfront' ),
			'catalog'  => __( 'Services', 'resellerfront' ),
			'prefix'   => 'P-',
			'max'      => 1,
			'item'     => __( 'Service', 'resellerfront' ),
			'steps'    => __( "Tell us about the job\nA few questions, about five minutes.\n\nAgree on the plan\nYou get the scope, the price and the dates.\n\nWe do the work\nFollow the progress on your own page.", 'resellerfront' ),
			'statuses' => __( "New | We have your request and will reply soon.\nPlanning | We are working out the plan and the price.\nIn progress | The work is under way.\nFinished | The work is done.", 'resellerfront' ),
			'faq'      => __( "When do I hear back?\nWe read every request and reply by email.\n\nDo I pay anything to ask?\nNo. You agree on a price before any work starts.", 'resellerfront' ),
			'fields'   => array(
				array( __( 'Service', 'resellerfront' ), 'item', 'item', 1, '', array() ),
				array( __( 'What do you need?', 'resellerfront' ), 'area', 'item', 1, __( 'Say what you want done and what a good result looks like.', 'resellerfront' ), array() ),
				array( __( 'When would you like it done?', 'resellerfront' ), 'date', 'item', 0, '', array() ),
				$company, $phone,
			),
			'groups'   => array( __( 'Services', 'resellerfront' ) => array( __( 'Example service A', 'resellerfront' ), __( 'Example service B', 'resellerfront' ), __( 'Example service C', 'resellerfront' ) ) ),
			'page'     => array( __( 'What to expect', 'resellerfront' ), __( "After you send your request, we read it and ask anything that isn't clear. Then you get a plan with the scope, the price and the dates.\n\nWork starts when you agree to the plan. Your own page shows where things stand.", 'resellerfront' ) ),
		),
		'software' => array(
			'name'     => __( 'Software and hosting', 'resellerfront' ),
			'about'    => __( 'Apps, hosting, phone systems, subscriptions. Customers pick a plan or ask for a demo.', 'resellerfront' ),
			'cta'      => __( 'Get started', 'resellerfront' ),
			'headline' => __( '{reseller} for your business', 'resellerfront' ),
			'intro'    => __( 'Choose a plan, tell us about your team, and we set everything up for you.', 'resellerfront' ),
			'catalog'  => __( 'Plans', 'resellerfront' ),
			'prefix'   => 'S-',
			'max'      => 1,
			'item'     => __( 'Plan', 'resellerfront' ),
			'steps'    => __( "Choose a plan\nNot sure? Send your questions with the form.\n\nWe set it up\nYou get your sign-in details when it is ready.\n\nGet help when you need it\nYour questions go to people who know your account.", 'resellerfront' ),
			'statuses' => __( "New | We have your request and will reply soon.\nSetting up | We are preparing your account.\nReady | Your account is ready to use.", 'resellerfront' ),
			'faq'      => __( "Can I change plans later?\nYes. Contact us and we move you to another plan.\n\nDo you help with the setup?\nYes. Tell us what you use today in the form.", 'resellerfront' ),
			'fields'   => array(
				array( __( 'Plan', 'resellerfront' ), 'item', 'item', 1, '', array() ),
				array( __( 'Number of users', 'resellerfront' ), 'number', 'item', 0, '', array() ),
				array( __( 'What do you want to do?', 'resellerfront' ), 'radio', 'item', 1, '', array( __( 'Start now', 'resellerfront' ), __( 'See a demo first', 'resellerfront' ), __( 'Ask a question', 'resellerfront' ) ) ),
				array( __( 'Anything we should know?', 'resellerfront' ), 'area', 'item', 0, __( 'For example, what you use today.', 'resellerfront' ), array() ),
				$company, $phone,
			),
			'groups'   => array( __( 'Plans', 'resellerfront' ) => array( __( 'Example plan A', 'resellerfront' ), __( 'Example plan B', 'resellerfront' ), __( 'Example plan C', 'resellerfront' ) ) ),
			'page'     => array( __( 'Getting started', 'resellerfront' ), __( "Choose a plan and send the form. We set up your account and email you when it is ready.\n\nMoving from something else? Tell us what you use today, so that we can plan the move with you.", 'resellerfront' ) ),
		),
		'repairs'  => array(
			'name'     => __( 'Repairs', 'resellerfront' ),
			'about'    => __( 'Devices, tools, instruments, equipment. Customers send something in and follow the repair.', 'resellerfront' ),
			'cta'      => __( 'Request a repair', 'resellerfront' ),
			'headline' => __( 'Repairs by {reseller}', 'resellerfront' ),
			'intro'    => __( "Tell us what's wrong, send it in, and follow the repair until it is back in your hands.", 'resellerfront' ),
			'catalog'  => __( 'What we repair', 'resellerfront' ),
			'prefix'   => 'RMA-',
			'max'      => 10,
			'item'     => __( 'Device', 'resellerfront' ),
			'steps'    => __( "Tell us what's wrong\nYou get a repair number right away.\n\nSend it to us\nPut the repair number in the box.\n\nGet it back\nWe repair it and send it straight to you.", 'resellerfront' ),
			'statuses' => __( "New | We are waiting for your package.\nReceived | We have your package.\nIn repair | It is on the repair bench.\nShipped back | It is on its way back to you.", 'resellerfront' ),
			'faq'      => __( "Can I send more than one device?\nYes. Add each one to the same request.\n\nHow do I follow my repair?\nYou get an email with a link to your own page. It always shows the latest progress.", 'resellerfront' ),
			'fields'   => array(
				array( __( 'Device', 'resellerfront' ), 'item', 'item', 1, '', array() ),
				array( __( 'Serial number', 'resellerfront' ), 'text', 'item', 0, __( 'Often marked S/N.', 'resellerfront' ), array() ),
				array( __( "What's wrong?", 'resellerfront' ), 'area', 'item', 1, __( 'When did it start? Does it happen every time?', 'resellerfront' ), array() ),
				array( __( 'Has it been dropped or wet?', 'resellerfront' ), 'radio', 'item', 0, '', array( __( 'No', 'resellerfront' ), __( 'Yes', 'resellerfront' ), __( 'Not sure', 'resellerfront' ) ) ),
				$company, $phone,
				array_replace( $address, array( __( 'Return address', 'resellerfront' ) ) ),
			),
			'groups'   => array( __( 'Devices', 'resellerfront' ) => array( __( 'Example device A', 'resellerfront' ), __( 'Example device B', 'resellerfront' ), __( 'Example device C', 'resellerfront' ) ) ),
			'page'     => array( __( 'How to pack a device for shipping', 'resellerfront' ), __( "Use a sturdy box and pad every side, so that nothing shifts when you shake it. Write your repair number on the outside and put a note with the same number inside.\n\nBack up your data first. Ask us before you ship batteries, and never ship one that is swollen or damaged.", 'resellerfront' ) ),
		),
		'blank'    => array(
			'name'     => __( 'Something else', 'resellerfront' ),
			'about'    => __( 'A short contact form and plain words. Build the rest yourself.', 'resellerfront' ),
			'cta'      => __( 'Send a request', 'resellerfront' ),
			'headline' => __( 'Welcome to {reseller}', 'resellerfront' ),
			'intro'    => __( 'Tell us what you need and we get back to you.', 'resellerfront' ),
			'catalog'  => __( 'What we offer', 'resellerfront' ),
			'prefix'   => 'R-',
			'max'      => 1,
			'item'     => __( 'Item', 'resellerfront' ),
			'steps'    => __( "Send your request\nFill in a short form.\n\nHear from us\nWe reply by email.\n\nFollow the progress\nYour own page shows the latest.", 'resellerfront' ),
			'statuses' => __( "New | We have your request and will reply soon.\nIn progress | We are working on it.\nDone | Your request is finished.", 'resellerfront' ),
			'faq'      => '',
			'fields'   => array( array( __( 'What do you need?', 'resellerfront' ), 'area', 'item', 1, '', array() ), $phone ),
			'groups'   => array(),
			'page'     => array(),
		),
	);
	return apply_filters( 'wlrs_setups', $s );
}

/**
 * The page templates a setup begins with. Place: 'menu', 'home' (a card in the list of pages), 'footer' or 'none'. Auto: new websites get the page.
 * Section: type, then its content. See wlrs_section_types().
 */
function wlrs_setup_pages( $s ) {
	$t = array(
		array( __( 'Home', 'resellerfront' ), 'home', 'none', 1, __( 'The first page of every website.', 'resellerfront' ), array(
			array( 'hero', array( 'heading' => $s['headline'], 'text' => $s['intro'], 'button' => '1' ) ),
			array( 'catalog', array( 'heading' => $s['catalog'], 'count' => '8' ) ),
			array( 'steps', array( 'heading' => __( 'How it works', 'resellerfront' ), 'pairs' => $s['steps'] ) ),
			array( 'cards', array( 'heading' => __( 'Good to know', 'resellerfront' ) ) ),
			array( 'faq', array( 'heading' => __( 'Questions and answers', 'resellerfront' ), 'pairs' => $s['faq'] ) ),
		) ),
		array( $s['catalog'], sanitize_title( $s['catalog'] ), 'menu', 1, __( 'Everything in the catalog, with a search box.', 'resellerfront' ), array(
			array( 'catalog', array( 'heading' => $s['catalog'], 'count' => 'all' ) ),
		) ),
		array( $s['cta'], 'request', 'none', 1, __( 'The request form. Buttons across the website lead here.', 'resellerfront' ), array(
			array( 'form', array( 'heading' => $s['cta'], 'text' => __( 'Fill in the form and get a page where you can follow your request.', 'resellerfront' ) ) ),
		) ),
		array( __( 'About us', 'resellerfront' ), 'about', 'menu', 0, __( 'Who the reseller is, with a picture.', 'resellerfront' ), array(
			array( 'text', array( 'heading' => __( 'About {reseller}', 'resellerfront' ), 'body' => __( 'Say who you are, who you help and why customers choose you.', 'resellerfront' ), 'side' => 'right' ) ),
			array( 'band', array( 'heading' => __( 'Ready to start?', 'resellerfront' ), 'text' => __( 'Send your request and hear back by email.', 'resellerfront' ), 'button' => '1' ) ),
		) ),
		array( __( 'Contact', 'resellerfront' ), 'contact', 'menu', 1, __( 'Phone, email and opening hours.', 'resellerfront' ), array(
			array( 'contact', array( 'heading' => __( 'Contact {reseller}', 'resellerfront' ), 'text' => __( 'Call or write to us with any question.', 'resellerfront' ) ) ),
		) ),
		array( __( 'Questions and answers', 'resellerfront' ), 'questions', 'footer', 0, __( 'A full page of answers.', 'resellerfront' ), array(
			array( 'faq', array( 'heading' => __( 'Questions and answers', 'resellerfront' ), 'pairs' => $s['faq'] ) ),
		) ),
		array( __( 'Offer', 'resellerfront' ), 'offer', 'menu', 0, __( 'A page for one promotion or announcement.', 'resellerfront' ), array(
			array( 'hero', array( 'heading' => __( 'What is new', 'resellerfront' ), 'text' => __( 'Describe the offer in one or two sentences.', 'resellerfront' ), 'button' => '1' ) ),
			array( 'text', array( 'heading' => __( 'The details', 'resellerfront' ), 'body' => __( 'Say what is included and until when.', 'resellerfront' ), 'side' => 'none' ) ),
		) ),
		array( __( 'Empty page', 'resellerfront' ), 'page', 'menu', 0, __( 'Start with a heading and a text, and add what you need.', 'resellerfront' ), array(
			array( 'text', array( 'heading' => __( 'A new page', 'resellerfront' ), 'body' => __( 'Write your text here.', 'resellerfront' ), 'side' => 'none' ) ),
		) ),
	);
	if ( ! empty( $s['home'] ) ) {
		$t[0][5] = $s['home'];
	}
	if ( ! empty( $s['page'] ) ) {
		$t[] = array( $s['page'][0], sanitize_title( $s['page'][0] ), 'home', 1, __( 'An article for customers.', 'resellerfront' ), array( array( 'text', array( 'heading' => $s['page'][0], 'body' => $s['page'][1], 'side' => 'none' ) ) ) );
	}
	return array_merge( $t, $s['pages'] ?? array() );
}

/** Puts a starting setup in place. Websites, requests and anything already in the catalog stay as they are. */
function wlrs_setup_apply( $key, $examples ) {
	$all = wlrs_setups();
	if ( ! isset( $all[ $key ] ) ) {
		return false;
	}
	$s = $all[ $key ];
	$o = (array) get_option( 'wlrs', array() );
	foreach ( array( 'cta', 'catalog', 'prefix', 'max', 'item', 'statuses' ) as $k ) {
		$o[ $k ] = $s[ $k ];
	}
	$o['setup']  = $key;
	$o['fields'] = array();
	foreach ( $s['fields'] as $f ) {
		$o['fields'][] = array( 'id' => $f[6] ?? 'f' . strtolower( wp_generate_password( 6, false ) ), 'label' => $f[0], 'type' => $f[1], 'per' => $f[2], 'req' => $f[3] ? '1' : '', 'hint' => $f[4], 'options' => $f[5] );
	}
	update_option( 'wlrs', array_merge( $o, (array) ( $s['settings'] ?? array() ) ) );
	if ( ! wlrs_tpls() ) {
		foreach ( wlrs_setup_pages( $s ) as $n => $t ) {
			$sec = array();
			foreach ( $t[5] as $i => $x ) {
				$sec[] = array( 'id' => $x[3] ?? 's' . ( $i + 1 ), 'type' => $x[0], 'set' => $x[1], 'on' => '1', 'lock' => $x[2] ?? '' );
			}
			wlrs_tpl_save( 0, $t[0], array( 'slug' => $t[1], 'place' => $t[2], 'auto' => $t[3] ? '1' : '', 'about' => $t[4], 'home' => 0 === $n ? '1' : '', 'sections' => $sec ), $n );
		}
	}
	$n = 0;
	foreach ( $examples ? $s['groups'] : array() as $group => $items ) {
		foreach ( $items as $name ) {
			wlrs_item_save( 0, array( 'name' => $name, 'group' => $group, 'text' => __( 'Replace this example with something you offer.', 'resellerfront' ), 'rank' => $n++ ) );
		}
	}
	do_action( 'wlrs_setup_done', $key );
	return true;
}
