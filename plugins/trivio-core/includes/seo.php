<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Trivio SEO: titles, meta descriptions, canonical, Open Graph, JSON-LD,
 * robots rules, favicon and sitemap clean-up. No SEO plugin needed.
 */

if ( ! defined( 'TRIVIO_SEO_LOADED' ) ) {
	define( 'TRIVIO_SEO_LOADED', true );

	$trivio_seo_tagline = 'Shop premium shoes, bags, watches, wallets and eyewear online in Bangladesh. Ready stock delivered in 1-3 days, or pre-order for less. Cash on delivery, bKash and Nagad.';

	// Clean, trimmed text for meta tags.
	$trivio_seo_clean = static function ( $text, $len = 158 ) {
		$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( preg_replace( '/<\/(p|h[1-6]|li|div)>|<br\s*\/?>/i', ' ', strip_shortcodes( (string) $text ) ) ) ) );
		if ( mb_strlen( $text ) > $len ) {
			$text = rtrim( mb_substr( $text, 0, $len - 1 ), " ,.;:-" ) . '…';
		}
		return $text;
	};

	$trivio_seo_is_utility = static function () {
		if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
			return true;
		}
		return is_page( 'track-order' ) || is_search() || is_404();
	};

	// Context data shared by every tag.
	$trivio_seo_ctx = static function () use ( $trivio_seo_clean, $trivio_seo_tagline ) {
		static $ctx = null;
		if ( null !== $ctx ) {
			return $ctx;
		}
		$ctx = array( 'desc' => '', 'url' => '', 'image' => '', 'type' => 'website' );
		$paged = max( 1, (int) get_query_var( 'paged' ) );

		if ( is_front_page() || is_home() ) {
			$ctx['desc'] = $trivio_seo_tagline;
			$ctx['url']  = home_url( '/' );
		} elseif ( function_exists( 'is_product' ) && is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product ) {
				$base = $product->get_short_description() ? $product->get_short_description() : $product->get_description();
				$price = $product->get_price() ? ' Price Tk ' . number_format( (float) $product->get_price() ) . '.' : '';
				$ship = 'onbackorder' === $product->get_stock_status() ? ' Pre-order now, delivered across Bangladesh.' : ' In stock, delivered across Bangladesh in 1-3 days.';
				$ctx['desc']  = $trivio_seo_clean( $trivio_seo_clean( $base, 100 ) . $price . $ship );
				$ctx['url']   = get_permalink( $product->get_id() );
				$img          = $product->get_image_id();
				$ctx['image'] = $img ? wp_get_attachment_image_url( $img, 'full' ) : '';
				$ctx['type']  = 'product';
			}
		} elseif ( function_exists( 'is_product_category' ) && ( is_product_category() || is_product_tag() ) ) {
			$term = get_queried_object();
			$ctx['desc'] = $term->description ? $trivio_seo_clean( $term->description ) : $trivio_seo_clean( 'Buy ' . strtolower( $term->name ) . ' online in Bangladesh at Trivio. Premium quality, ready stock and pre-order, cash on delivery across Bangladesh.' );
			$ctx['url']  = get_term_link( $term );
			if ( $paged > 1 ) {
				$ctx['url'] = trailingslashit( $ctx['url'] ) . 'page/' . $paged . '/';
			}
			$thumb = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			if ( $thumb ) {
				$ctx['image'] = wp_get_attachment_image_url( $thumb, 'full' );
			}
		} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
			$ctx['desc'] = 'Browse every Trivio product: premium shoes, bags, watches, wallets and eyewear. Ready stock and pre-order with cash on delivery across Bangladesh.';
			$ctx['url']  = wc_get_page_permalink( 'shop' );
			if ( $paged > 1 ) {
				$ctx['url'] = trailingslashit( $ctx['url'] ) . 'page/' . $paged . '/';
			}
		} elseif ( is_singular() ) {
			$post = get_queried_object();
			$ctx['desc'] = $trivio_seo_clean( has_excerpt( $post ) ? $post->post_excerpt : $post->post_content );
			$ctx['url']  = get_permalink( $post );
			if ( has_post_thumbnail( $post ) ) {
				$ctx['image'] = get_the_post_thumbnail_url( $post, 'full' );
			}
		}
		if ( ! $ctx['desc'] ) {
			$ctx['desc'] = $trivio_seo_tagline;
		}
		if ( ! $ctx['image'] ) {
			$ctx['image'] = get_template_directory_uri() . '/assets/icon-512.png';
		}
		return $ctx;
	};

	// Titles with keywords and location.
	add_filter(
		'document_title_parts',
		static function ( $parts ) {
			if ( is_front_page() || is_home() ) {
				return array( 'title' => 'Trivio', 'tagline' => 'Premium Shoes, Bags, Watches & Accessories in Bangladesh' );
			}
			if ( function_exists( 'is_product_category' ) && is_product_category() ) {
				$parts['title'] = single_term_title( '', false ) . ' - Buy Online in Bangladesh';
			} elseif ( function_exists( 'is_shop' ) && is_shop() && ! is_search() ) {
				$parts['title'] = 'Shop All Products Online in Bangladesh';
			} elseif ( function_exists( 'is_product' ) && is_product() ) {
				$parts['title'] = single_post_title( '', false ) . ' - Price in Bangladesh';
			}
			return $parts;
		},
		20
	);
	add_filter( 'document_title_separator', static function () { return '|'; } );

	// Robots: keep utility, search and filtered URLs out of Google.
	add_filter(
		'wp_robots',
		static function ( $robots ) use ( $trivio_seo_is_utility ) {
			$filtered = false;
			foreach ( array( 'orderby', 'stock', 'min_price', 'max_price', 'filter', 'add-to-cart' ) as $q ) {
				if ( isset( $_GET[ $q ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
					$filtered = true;
				}
			}
			if ( $trivio_seo_is_utility() || $filtered ) {
				$robots['noindex'] = true;
				$robots['follow']  = true;
			} else {
				$robots['max-snippet']       = '-1';
				$robots['max-video-preview'] = '-1';
			}
			return $robots;
		},
		20
	);

	// Head tags.
	add_action(
		'wp_head',
		static function () use ( $trivio_seo_ctx, $trivio_seo_is_utility ) {
			$ctx   = $trivio_seo_ctx();
			$icons = get_template_directory_uri() . '/assets/';
			echo '<link rel="icon" href="' . esc_url( $icons . 'favicon.svg' ) . '" type="image/svg+xml">' . "\n";
			echo '<link rel="icon" href="' . esc_url( $icons . 'icon-48.png' ) . '" sizes="48x48" type="image/png">' . "\n";
			echo '<link rel="icon" href="' . esc_url( $icons . 'icon-192.png' ) . '" sizes="192x192" type="image/png">' . "\n";
			echo '<link rel="apple-touch-icon" href="' . esc_url( $icons . 'icon-180.png' ) . '">' . "\n";

			if ( $trivio_seo_is_utility() ) {
				return;
			}
			echo '<meta name="description" content="' . esc_attr( $ctx['desc'] ) . '">' . "\n";
			// WordPress prints canonical for singular pages only.
			if ( $ctx['url'] && ! is_singular() && ! is_wp_error( $ctx['url'] ) ) {
				echo '<link rel="canonical" href="' . esc_url( $ctx['url'] ) . '">' . "\n";
			}
			$title = wp_get_document_title();
			$url   = is_wp_error( $ctx['url'] ) ? home_url( '/' ) : ( $ctx['url'] ? $ctx['url'] : home_url( add_query_arg( array() ) ) );
			$og    = array(
				'og:site_name'   => 'Trivio',
				'og:locale'      => 'en_US',
				'og:type'        => $ctx['type'],
				'og:title'       => $title,
				'og:description' => $ctx['desc'],
				'og:url'         => $url,
				'og:image'       => $ctx['image'],
			);
			foreach ( $og as $k => $v ) {
				echo '<meta property="' . esc_attr( $k ) . '" content="' . esc_attr( $v ) . '">' . "\n";
			}
			if ( 'product' === $ctx['type'] ) {
				$product = wc_get_product( get_queried_object_id() );
				if ( $product && $product->get_price() ) {
					echo '<meta property="product:price:amount" content="' . esc_attr( $product->get_price() ) . '">' . "\n";
					echo '<meta property="product:price:currency" content="BDT">' . "\n";
				}
			}
			echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

			// JSON-LD.
			$graph = array();
			$org   = array(
				'@type'        => 'OnlineStore',
				'@id'          => home_url( '/#organization' ),
				'name'         => 'Trivio',
				'url'          => home_url( '/' ),
				'logo'         => $icons . 'icon-512.png',
				'email'        => 'care@triviobd.com',
				'telephone'    => '+8801780941957',
				'address'      => array( '@type' => 'PostalAddress', 'addressLocality' => 'Dhaka', 'addressCountry' => 'BD' ),
				'areaServed'   => array( '@type' => 'Country', 'name' => 'Bangladesh' ),
				'currenciesAccepted' => 'BDT',
				'paymentAccepted'    => 'Cash on delivery, bKash, Nagad',
				'contactPoint' => array( '@type' => 'ContactPoint', 'telephone' => '+8801780941957', 'email' => 'care@triviobd.com', 'contactType' => 'customer service', 'areaServed' => 'BD', 'availableLanguage' => array( 'English', 'Bengali' ) ),
			);
			if ( is_front_page() || is_home() ) {
				$graph[] = $org;
				$graph[] = array(
					'@type'           => 'WebSite',
					'@id'             => home_url( '/#website' ),
					'name'            => 'Trivio',
					'url'             => home_url( '/' ),
					'publisher'       => array( '@id' => home_url( '/#organization' ) ),
					'potentialAction' => array(
						'@type'       => 'SearchAction',
						'target'      => home_url( '/?s={search_term_string}&post_type=product' ),
						'query-input' => 'required name=search_term_string',
					),
				);
			}
			if ( $graph ) {
				echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
			}
		},
		3
	);

	// Product schema: real brand, SKU fallback, shipping country and return policy.
	add_filter(
		'woocommerce_structured_data_product',
		static function ( $markup, $product ) {
			$markup['brand'] = array( '@type' => 'Brand', 'name' => 'Trivio' );
			if ( empty( $markup['sku'] ) || is_numeric( $markup['sku'] ) ) {
				$markup['sku'] = 'TRV-' . $product->get_id();
			}
			if ( ! empty( $markup['offers'][0] ) ) {
				$markup['offers'][0]['itemCondition']   = 'https://schema.org/NewCondition';
				$markup['offers'][0]['hasMerchantReturnPolicy'] = array(
					'@type'                => 'MerchantReturnPolicy',
					'applicableCountry'    => 'BD',
					'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
					'merchantReturnDays'   => 2,
					'itemCondition'        => 'https://schema.org/DamagedCondition',
					'merchantReturnLink'   => home_url( '/refund-policy/' ),
				);
				$markup['offers'][0]['shippingDetails'] = array(
					'@type'               => 'OfferShippingDetails',
					'shippingDestination' => array( '@type' => 'DefinedRegion', 'addressCountry' => 'BD' ),
				);
			}
			return $markup;
		},
		20,
		2
	);

	// Sitemap: no user list (it exposes the admin login), no utility pages, no empty blog taxonomies.
	add_filter(
		'wp_sitemaps_add_provider',
		static function ( $provider, $name ) {
			return 'users' === $name ? false : $provider;
		},
		10,
		2
	);
	add_filter(
		'wp_sitemaps_taxonomies',
		static function ( $taxonomies ) {
			unset( $taxonomies['post_format'], $taxonomies['post_tag'], $taxonomies['category'], $taxonomies['product_brand'] );
			return $taxonomies;
		}
	);
	add_filter(
		'wp_sitemaps_post_types',
		static function ( $types ) {
			$posts = wp_count_posts( 'post' );
			if ( empty( $posts->publish ) ) {
				unset( $types['post'] );
			}
			return $types;
		}
	);
	add_filter(
		'wp_sitemaps_posts_query_args',
		static function ( $args, $post_type ) {
			if ( 'page' === $post_type && function_exists( 'wc_get_page_id' ) ) {
				$exclude = array_filter( array( wc_get_page_id( 'cart' ), wc_get_page_id( 'checkout' ), wc_get_page_id( 'myaccount' ) ) );
				$track   = get_page_by_path( 'track-order' );
				if ( $track ) {
					$exclude[] = $track->ID;
				}
				$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), $exclude );
			}
			return $args;
		},
		10,
		2
	);

	// Author archives are thin and reveal the admin login: send them home.
	add_action(
		'template_redirect',
		static function () {
			if ( is_author() ) {
				wp_safe_redirect( home_url( '/' ), 301 );
				exit;
			}
		}
	);
	add_filter(
		'rest_endpoints',
		static function ( $endpoints ) {
			if ( ! is_user_logged_in() ) {
				unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
			}
			return $endpoints;
		}
	);

	// robots.txt: block internal search and cart URLs from crawl budget.
	add_filter(
		'robots_txt',
		static function ( $output ) {
			$extra = "Disallow: /?s=\nDisallow: /*?s=\nDisallow: /cart/\nDisallow: /checkout/\nDisallow: /my-account/\nDisallow: /*?orderby=\n";
			return preg_replace( '/(Allow: \/wp-admin\/admin-ajax\.php\n)/', "$1" . $extra, $output, 1 );
		},
		99
	);
	// trivio-seo-round2: sitemap lastmod, IndexNow pings, llms.txt for AI assistants.
	add_filter(
		'wp_sitemaps_posts_entry',
		static function ( $entry, $post ) {
			$entry['lastmod'] = get_post_modified_time( 'c', true, $post );
			return $entry;
		},
		10,
		2
	);

	add_action(
		'save_post',
		static function ( $post_id, $post ) {
			if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'publish' !== $post->post_status ) {
				return;
			}
			if ( ! in_array( $post->post_type, array( 'product', 'post', 'page' ), true ) ) {
				return;
			}
			$key = get_option( 'trivio_indexnow_key' );
			if ( ! $key || get_transient( 'trivio_indexnow_' . $post_id ) ) {
				return;
			}
			set_transient( 'trivio_indexnow_' . $post_id, 1, 10 * MINUTE_IN_SECONDS );
			wp_remote_post(
				'https://api.indexnow.org/indexnow',
				array(
					'blocking' => false,
					'timeout'  => 3,
					'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
					'body'     => wp_json_encode(
						array(
							'host'        => wp_parse_url( home_url(), PHP_URL_HOST ),
							'key'         => $key,
							'keyLocation' => home_url( '/' . $key . '.txt' ),
							'urlList'     => array( get_permalink( $post_id ) ),
						)
					),
				)
			);
		},
		99,
		2
	);

	add_action(
		'parse_request',
		static function () {
			$path = isset( $_SERVER['REQUEST_URI'] ) ? strtok( wp_unslash( $_SERVER['REQUEST_URI'] ), '?' ) : ''; // phpcs:ignore
			if ( '/llms.txt' !== $path || ! function_exists( 'wc_get_products' ) ) {
				return;
			}
			$o  = "# Trivio\n\n> Trivio (triviobd.com) is an online store in Bangladesh for premium shoes, bags, watches, wallets and sunglasses. Ready stock is delivered in 1-3 working days and pre-order items in 15-20 days, anywhere in Bangladesh. Payment by cash on delivery, bKash or Nagad.\n\n";
			$o .= "Contact: care@triviobd.com, phone and WhatsApp +880 1780 941957. Based in Dhaka, Bangladesh.\n\n## Categories\n\n";
			foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) ) as $t ) {
				$o .= '- [' . $t->name . '](' . get_term_link( $t ) . '): ' . wp_trim_words( wp_strip_all_tags( $t->description ), 25, '...' ) . "\n";
			}
			$o .= "\n## Products\n\n";
			foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => 200 ) ) as $p ) {
				$avail = 'onbackorder' === $p->get_stock_status() ? 'pre-order' : ( $p->is_in_stock() ? 'in stock' : 'out of stock' );
				$o    .= '- [' . $p->get_name() . '](' . $p->get_permalink() . '): Tk ' . number_format( (float) $p->get_price() ) . ', ' . $avail . '. ' . wp_strip_all_tags( $p->get_short_description() ) . "\n";
			}
			$o .= "\n## Help\n\n";
			foreach ( array( 'about-us', 'delivery-policy', 'refund-policy', 'contact', 'track-order' ) as $slug ) {
				$pg = get_page_by_path( $slug );
				if ( $pg && 'publish' === $pg->post_status ) {
					$o .= '- [' . get_the_title( $pg ) . '](' . get_permalink( $pg ) . ")\n";
				}
			}
			status_header( 200 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			header( 'X-Robots-Tag: noindex' );
			echo $o; // phpcs:ignore
			exit;
		},
		0
	);
	// Showcase images (show__img alt): theme prints an empty alt; use the image's own alt text.
	add_filter(
		'wp_get_attachment_image_attributes',
		static function ( $attr, $attachment ) {
			if ( isset( $attr['class'] ) && false !== strpos( $attr['class'], 'show__img' ) && empty( $attr['alt'] ) ) {
				$alt = get_post_meta( $attachment->ID, '_wp_attachment_image_alt', true );
				if ( $alt ) {
					$attr['alt'] = $alt;
				}
			}
			return $attr;
		},
		20,
		2
	);
	// Blog listing shortcode [trivio_blog] for the Blog page, styled with the theme's postlist.
	add_shortcode(
		'trivio_blog',
		static function () {
			$q = new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 30, 'ignore_sticky_posts' => true ) );
			if ( ! $q->have_posts() ) {
				return '<p>New guides are coming soon.</p>';
			}
			$h = '<ul class="postlist">';
			while ( $q->have_posts() ) {
				$q->the_post();
				$h .= '<li><a href="' . esc_url( get_permalink() ) . '"><h2>' . esc_html( get_the_title() ) . '</h2></a><p>' . esc_html( get_the_excerpt() ) . '</p></li>';
			}
			wp_reset_postdata();
			return $h . '</ul>';
		}
	);

	// Footer link to the Blog page (theme footer has no hook, so it rides on the contact shortcode).
	add_filter(
		'do_shortcode_tag',
		static function ( $output, $tag ) {
			if ( 'trivio_contact' !== $tag || is_admin() ) {
				return $output;
			}
			$blog = get_page_by_path( 'blog' );
			if ( ! $blog || 'publish' !== $blog->post_status ) {
				return $output;
			}
			return '<ul class="site-foot__links"><li><a href="' . esc_url( get_permalink( $blog ) ) . '">Blog and guides</a></li></ul>' . $output;
		},
		10,
		2
	);
}