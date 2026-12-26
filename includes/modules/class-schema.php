<?php
/**
 * Grafo JSON-LD del sitio y ampliación del Product de WooCommerce.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Modules;

use Espx\SEO\Key_Pages;
use Espx\SEO\Languages;
use Espx\SEO\Options;
use Espx\SEO\Plugin;
use Espx\SEO\Support;

defined( 'ABSPATH' ) || exit;

/** Grafo JSON-LD del sitio y ampliación del Product de WooCommerce. */
final class Schema {

	/**
	 * Conecta el módulo con WordPress.
	 */
	public static function register(): void {
		add_action( 'wp_head', array( self::class, 'graph' ), 5 );
		add_action( 'wp_footer', array( self::class, 'faq' ), 20 );
		add_filter( 'woocommerce_structured_data_type_for_page', array( self::class, 'woo_types' ) );
		if ( Options::on( 'schema_product' ) ) {
			add_filter( 'woocommerce_structured_data_product', array( self::class, 'product' ), 30, 2 );
		}
	}

	/**
	 * WooCommerce emite por su cuenta tienda, web y migas: se retiran las que ya cubre el grafo.
	 *
	 * @param array $types Tipos.
	 * @return array
	 */
	public static function woo_types( array $types ): array {
		$drop = array();
		if ( Options::on( 'schema_site' ) ) {
			$drop[] = 'website';
			if ( self::return_policy() ) {
				$drop[] = 'onlinestore';
			}
		}
		if ( Options::on( 'schema_crumbs' ) && Breadcrumbs::trail() ) {
			$drop[] = 'breadcrumblist';
		}
		$types   = array_diff( $types, $drop );
		$types[] = 'productgroup';
		return $types;
	}

	/**
	 * Emite el grafo JSON-LD de la página.
	 */
	public static function graph(): void {
		if ( is_404() || is_search() || Facets::is_filtered() ) {
			return;
		}
		$graph = array();
		$url   = Meta::canonical();
		$crumb = Options::on( 'schema_crumbs' ) ? Breadcrumbs::schema() : array();
		if ( $crumb ) {
			$crumb['@id'] = $url . '#breadcrumb';
		}

		if ( Options::on( 'schema_site' ) ) {
			$graph[] = self::organization();
			$graph[] = self::website();
			$graph[] = self::webpage( $url, (bool) $crumb );
		}
		if ( $crumb ) {
			$graph[] = $crumb;
		}
		if ( Options::on( 'schema_article' ) && is_singular( 'post' ) ) {
			$graph[] = self::article( $url );
		}
		if ( is_author() ) {
			$graph[] = self::person( get_queried_object_id() );
		}
		if ( Options::on( 'schema_list' ) && Plugin::woo() && ( is_shop() || is_product_taxonomy() ) ) {
			$graph[] = self::item_list( $url );
		}
		$graph = array_values( array_filter( array_map( array( Support::class, 'clean' ), (array) apply_filters( 'espx_seo_graph', $graph ) ) ) );
		if ( $graph ) {
			Support::jsonld(
				array(
					'@context' => 'https://schema.org',
					'@graph'   => $graph,
				)
			);
		}
	}

	/**
	 * Identificador de una entidad del sitio.
	 *
	 * @param string $fragment Fragmento de la URL.
	 * @return string
	 */
	private static function id( string $fragment ): string {
		return Languages::home() . '#' . $fragment; // La misma entidad en todos los idiomas.
	}

	/**
	 * Datos de la empresa.
	 *
	 * @return array
	 */
	public static function organization(): array {
		$logo = (string) Options::get( 'org_logo' );
		if ( ! $logo ) {
			$logo = Support::either( (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' ), (string) get_site_icon_url( 512 ) );
		}
		$type  = (string) Options::get( 'org_type' );
		$phone = (string) Options::get( 'org_phone' );
		$email = sanitize_email( (string) Options::get( 'org_email' ) );
		$org   = array(
			'@type'        => $type,
			'@id'          => self::id( 'organization' ),
			'name'         => Support::org_name(),
			'legalName'    => Options::get( 'org_legal' ),
			'description'  => Options::t( 'org_desc' ),
			'url'          => Languages::home(),
			'logo'         => $logo ? array(
				'@type' => 'ImageObject',
				'@id'   => self::id( 'logo' ),
				'url'   => $logo,
			) : '',
			'image'        => $logo ? array( '@id' => self::id( 'logo' ) ) : '',
			'vatID'        => Options::get( 'org_vat' ),
			'foundingDate' => Options::get( 'org_founded' ),
			'telephone'    => $phone,
			'email'        => $email,
			'sameAs'       => array_values( array_filter( Options::lines( 'org_social' ), static fn( $u ) => (bool) wp_http_validate_url( $u ) || 0 === strpos( $u, 'https://' ) ) ),
			'contactPoint' => $phone || $email ? array(
				'@type'             => 'ContactPoint',
				'contactType'       => 'customer service',
				'telephone'         => $phone,
				'email'             => $email,
				'url'               => Key_Pages::get( 'contact' )['url'] ?? '',
				'availableLanguage' => Options::lines( 'org_langs' ),
			) : '',
		);
		if ( Options::get( 'org_street' ) || Options::get( 'org_city' ) ) {
			$org['address'] = array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => Options::get( 'org_street' ),
				'postalCode'      => Options::get( 'org_zip' ),
				'addressLocality' => Options::get( 'org_city' ),
				'addressRegion'   => Options::get( 'org_region' ),
				'addressCountry'  => strtoupper( (string) Options::get( 'org_country' ) ),
			);
		}
		$org['hasMerchantReturnPolicy'] = self::return_policy();
		$org['hasShippingService']      = self::shipping_service();
		return $org;
	}

	/**
	 * Códigos de país válidos de una lista.
	 *
	 * @param string $codes Códigos separados por comas.
	 * @return array
	 */
	private static function countries( string $codes ): array {
		return array_values( array_filter( array_map( static fn( $c ) => strtoupper( trim( $c ) ), Support::split( $codes ) ), static fn( $c ) => (bool) preg_match( '/^[A-Z]{2}$/', $c ) ) );
	}

	/**
	 * Política de devoluciones.
	 *
	 * @return array
	 */
	public static function return_policy(): array {
		$type = (string) Options::get( 'return_type' );
		$page = Key_Pages::get( 'returns' );
		$link = Support::either( (string) Options::get( 'return_url' ), $page['url'] ?? '' );
		$area = self::countries( (string) Options::get( 'return_countries' ) );
		if ( '' === $type || ! $area ) {
			return array();
		}
		$policy = array(
			'@type'                => 'MerchantReturnPolicy',
			'applicableCountry'    => $area,
			'returnPolicyCountry'  => strtoupper( (string) Options::get( 'org_country' ) ),
			'returnPolicyCategory' => 'https://schema.org/' . array(
				'finite'    => 'MerchantReturnFiniteReturnWindow',
				'none'      => 'MerchantReturnNotPermitted',
				'unlimited' => 'MerchantReturnUnlimitedWindow',
			)[ $type ],
			'merchantReturnLink'   => $link,
		);
		if ( 'none' !== $type ) {
			$fees                   = (string) Options::get( 'return_fees' );
			$policy['returnMethod'] = 'https://schema.org/ReturnByMail';
			$policy['returnFees']   = 'https://schema.org/' . array(
				'free'     => 'FreeReturn',
				'customer' => 'ReturnFeesCustomerResponsibility',
				'fixed'    => 'ReturnShippingFees',
			)[ $fees ];
			if ( 'finite' === $type ) {
				$policy['merchantReturnDays'] = (int) Options::get( 'return_days' );
			}
			if ( 'fixed' === $fees ) {
				$policy['returnShippingFeesAmount'] = self::money( (string) Options::get( 'return_cost' ) );
			}
		}
		return Support::clean( $policy );
	}

	/**
	 * Moneda de la tienda.
	 *
	 * @return string
	 */
	private static function currency(): string {
		return function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'EUR';
	}

	/**
	 * Importe con su moneda.
	 *
	 * @param string $amount Importe.
	 * @return array
	 */
	private static function money( string $amount ): array {
		return array(
			'@type'    => 'MonetaryAmount',
			'value'    => (float) str_replace( ',', '.', $amount ),
			'currency' => self::currency(),
		);
	}

	/**
	 * «2-4» → rango de días.
	 *
	 * @param string $range Rango de días, por ejemplo «2-4».
	 * @return array
	 */
	private static function days( string $range ): array {
		if ( ! preg_match( '/^\s*(\d+)\s*(?:[-–a]\s*(\d+))?\s*$/u', $range, $m ) ) {
			return array();
		}
		return array(
			'@type'    => 'QuantitativeValue',
			'minValue' => (int) $m[1],
			'maxValue' => (int) ( $m[2] ?? $m[1] ),
			'unitCode' => 'DAY',
		);
	}

	/**
	 * Servicios de envío de la empresa.
	 *
	 * @return array
	 */
	private static function shipping_service(): array {
		$out = array();
		foreach ( (array) Options::get( 'shipping' ) as $row ) {
			$area = self::countries( (string) ( $row['countries'] ?? '' ) );
			if ( ! $area || '' === (string) $row['rate'] ) {
				continue;
			}
			$region     = array_map(
				static fn( $c ) => array(
					'@type'          => 'DefinedRegion',
					'addressCountry' => $c,
				),
				$area
			);
			$transit    = self::days( (string) $row['transit'] );
			$base       = array(
				'@type'               => 'ShippingConditions',
				'shippingDestination' => $region,
				'transitTime'         => $transit ? array(
					'@type'    => 'ServicePeriod',
					'duration' => $transit,
				) : '',
			);
			$free       = (float) str_replace( ',', '.', (string) $row['free_from'] );
			$conditions = array( $base + array( 'shippingRate' => self::money( (string) $row['rate'] ) ) );
			if ( $free > 0 ) {
				$conditions[0]['orderValue'] = array(
					'@type'    => 'MonetaryAmount',
					'minValue' => 0,
					'maxValue' => round( $free - 0.01, 2 ),
					'currency' => self::currency(),
				);
				$conditions[]                = $base + array(
					'shippingRate' => self::money( '0' ),
					'orderValue'   => array(
						'@type'    => 'MonetaryAmount',
						'minValue' => $free,
						'currency' => self::currency(),
					),
				);
			}
			$handling = self::days( (string) $row['handling'] );
			$out[]    = array(
				'@type'              => 'ShippingService',
				'name'               => sprintf( /* translators: %s: list of countries */ __( 'Shipping: %s', 'espx-seo' ), implode( ', ', $area ) ),
				'fulfillmentType'    => 'https://schema.org/FulfillmentTypeDelivery',
				'handlingTime'       => $handling ? array(
					'@type'    => 'ServicePeriod',
					'duration' => $handling,
				) : '',
				'shippingConditions' => $conditions,
			);
		}
		return $out;
	}

	/**
	 * Versión por producto (OfferShippingDetails) para ofertas que no la traen de WooCommerce.
	 *
	 * @param float $price Precio.
	 * @return array
	 */
	private static function shipping_details( float $price ): array {
		$out = array();
		foreach ( (array) Options::get( 'shipping' ) as $row ) {
			$area = self::countries( (string) ( $row['countries'] ?? '' ) );
			if ( ! $area || '' === (string) $row['rate'] ) {
				continue;
			}
			$free  = (float) str_replace( ',', '.', (string) $row['free_from'] );
			$rate  = $free > 0 && $price >= $free ? '0' : (string) $row['rate'];
			$out[] = array(
				'@type'               => 'OfferShippingDetails',
				'shippingRate'        => self::money( $rate ),
				'shippingDestination' => array_map(
					static fn( $c ) => array(
						'@type'          => 'DefinedRegion',
						'addressCountry' => $c,
					),
					$area
				),
				'deliveryTime'        => array(
					'@type'        => 'ShippingDeliveryTime',
					'handlingTime' => self::days( (string) $row['handling'] ),
					'transitTime'  => self::days( (string) $row['transit'] ),
				),
			);
		}
		return $out;
	}

	/**
	 * Datos del sitio web.
	 *
	 * @return array
	 */
	private static function website(): array {
		$site = array(
			'@type'      => 'WebSite',
			'@id'        => self::id( 'website' ),
			'url'        => home_url( '/' ),
			'name'       => Support::org_name(),
			'inLanguage' => str_replace( '_', '-', get_locale() ),
			'publisher'  => array( '@id' => self::id( 'organization' ) ),
		);
		if ( Options::on( 'schema_search' ) ) {
			$site['potentialAction'] = array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => home_url( '/?s={search_term_string}' ) . ( Plugin::woo() ? '&post_type=product' : '' ),
				),
				'query-input' => 'required name=search_term_string',
			);
		}
		return $site;
	}

	/**
	 * Datos de la página actual.
	 *
	 * @param string $url   Dirección de la página.
	 * @param bool   $crumb Si la página tiene migas de pan.
	 * @return array
	 */
	private static function webpage( string $url, bool $crumb ): array {
		list( $kind, $id ) = Support::current();
		$type              = 'WebPage';
		if ( is_author() ) {
			$type = 'ProfilePage';
		} elseif ( ! is_singular() && ! is_front_page() ) {
			$type = 'CollectionPage';
		} elseif ( 'post' === $kind && Key_Pages::is( 'about', $id ) ) {
			$type = 'AboutPage';
		} elseif ( 'post' === $kind && Key_Pages::is( 'contact', $id ) ) {
			$type = 'ContactPage';
		}
		$meta = Meta::current();
		return array(
			'@type'         => $type,
			'@id'           => $url . '#webpage',
			'url'           => $url,
			'name'          => $meta['title'],
			'description'   => $meta['desc'],
			'inLanguage'    => str_replace( '_', '-', get_locale() ),
			'isPartOf'      => array( '@id' => self::id( 'website' ) ),
			'about'         => is_front_page() || in_array( $type, array( 'AboutPage', 'ContactPage' ), true ) ? array( '@id' => self::id( 'organization' ) ) : '',
			'breadcrumb'    => $crumb ? array( '@id' => $url . '#breadcrumb' ) : '',
			'datePublished' => 'post' === $kind && $id ? get_the_date( 'c', $id ) : '',
			'dateModified'  => 'post' === $kind && $id ? get_the_modified_date( 'c', $id ) : '',
			'mainEntity'    => is_author() ? array( '@id' => $url . '#person' ) : '',
		);
	}

	/**
	 * Datos de un autor.
	 *
	 * @param int $user Usuario.
	 * @return array
	 */
	public static function person( int $user ): array {
		return array(
			'@type'       => 'Person',
			'@id'         => get_author_posts_url( $user ) . '#person',
			'name'        => get_the_author_meta( 'display_name', $user ),
			'url'         => get_author_posts_url( $user ),
			'description' => Support::plain( (string) get_the_author_meta( 'description', $user ) ),
			'jobTitle'    => Support::meta( 'user', $user, 'job' ),
			'knowsAbout'  => Support::split( (string) Support::meta( 'user', $user, 'expert' ) ),
			'sameAs'      => Support::split( (string) Support::meta( 'user', $user, 'profiles' ) ),
			'worksFor'    => array( '@id' => self::id( 'organization' ) ),
		);
	}

	/**
	 * Datos de una entrada.
	 *
	 * @param string $url Dirección de la página.
	 * @return array
	 */
	private static function article( string $url ): array {
		$post  = get_queried_object();
		$image = get_the_post_thumbnail_url( $post, 'full' );
		$cites = array();
		foreach ( (array) Support::meta( 'post', $post->ID, 'sources' ) as $row ) {
			if ( is_array( $row ) && $row['url'] ) {
				$cites[] = array(
					'@type' => 'CreativeWork',
					'name'  => $row['label'],
					'url'   => $row['url'],
				);
			}
		}
		return array(
			'@type'            => 'BlogPosting',
			'@id'              => $url . '#article',
			'headline'         => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ),
			'description'      => Meta::current()['desc'],
			'image'            => $image ? $image : '',
			'datePublished'    => get_the_date( 'c', $post ),
			'dateModified'     => get_the_modified_date( 'c', $post ),
			'inLanguage'       => str_replace( '_', '-', get_locale() ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
			'author'           => self::person( (int) $post->post_author ),
			'publisher'        => array( '@id' => self::id( 'organization' ) ),
			'citation'         => $cites,
		);
	}

	/**
	 * Lista de productos de la página, con los mismos precios y stock que ve el cliente.
	 *
	 * @param string $url Dirección de la página.
	 * @return array
	 */
	private static function item_list( string $url ): array {
		global $wp_query;
		$items  = array();
		$offset = ( Support::page_number() - 1 ) * (int) $wp_query->get( 'posts_per_page' );
		foreach ( (array) $wp_query->posts as $i => $post ) {
			$product = wc_get_product( $post );
			if ( ! $product || ! $product->is_visible() ) {
				continue;
			}
			$brand = Support::brand( $product );
			$price = Support::price( $product );
			$item  = array(
				'@type' => 'Product',
				'@id'   => $product->get_permalink() . '#product',
				'name'  => html_entity_decode( wp_strip_all_tags( $product->get_name() ), ENT_QUOTES, 'UTF-8' ),
				'url'   => $product->get_permalink(),
				'image' => (string) wp_get_attachment_image_url( (int) $product->get_image_id(), 'full' ),
				'brand' => $brand ? array(
					'@type' => 'Brand',
					'name'  => $brand,
				) : '',
			);
			if ( '' !== $price ) {
				$offer          = array(
					'priceCurrency' => self::currency(),
					'availability'  => 'https://schema.org/' . Support::availability( $product ),
					'url'           => $product->get_permalink(),
				);
				$high           = $product->is_type( 'variable' ) ? wc_format_decimal( $product->get_variation_price( 'max', true ), wc_get_price_decimals() ) : $price;
				$item['offers'] = $high !== $price
					? array(
						'@type'      => 'AggregateOffer',
						'lowPrice'   => $price,
						'highPrice'  => $high,
						'offerCount' => count( $product->get_children() ),
					) + $offer
					: array(
						'@type' => 'Offer',
						'price' => $price,
					) + $offer;
			}
			if ( $product->get_rating_count() && wc_review_ratings_enabled() ) {
				$item['aggregateRating'] = array(
					'@type'       => 'AggregateRating',
					'ratingValue' => $product->get_average_rating(),
					'reviewCount' => $product->get_review_count(),
				);
			}
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $offset + $i + 1,
				'item'     => $item,
			);
		}
		return $items ? array(
			'@type'           => 'ItemList',
			'@id'             => $url . '#products',
			'numberOfItems'   => count( $items ),
			'itemListElement' => $items,
		) : array();
	}

	/* ---------- Ficha de producto ---------- */

	/**
	 * Atributos con propiedad propia en schema.org.
	 *
	 * @param string $name Nombre.
	 * @return string
	 */
	private static function mapped( string $name ): string {
		$slug = sanitize_title( str_replace( array( 'attribute_', 'pa_' ), '', $name ) );
		$map  = (array) apply_filters(
			'espx_seo_attribute_map',
			array(
				'color'    => array( 'color', 'colour', 'colores', 'couleur', 'cor' ),
				'size'     => array( 'talla', 'size', 'taille', 'tamano', 'tallas', 'pointure', 'talle' ),
				'material' => array( 'material', 'materiales', 'materia', 'matiere', 'composicion' ),
				'pattern'  => array( 'estampado', 'pattern', 'motif', 'patron' ),
			)
		);
		foreach ( $map as $property => $slugs ) {
			if ( in_array( $slug, $slugs, true ) ) {
				return $property;
			}
		}
		return '';
	}

	/**
	 * Atributos visibles: array( etiqueta => array( valores, propiedad ) ). También alimenta la tabla y el feed.
	 *
	 * @param \WC_Product $product Producto.
	 * @return array
	 */
	public static function attributes( \WC_Product $product ): array {
		$out = array();
		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute instanceof \WC_Product_Attribute || ! $attribute->get_visible() ) {
				continue;
			}
			$values = $attribute->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) ) : $attribute->get_options();
			$values = array_map( static fn( $v ) => html_entity_decode( wp_strip_all_tags( (string) $v ), ENT_QUOTES, 'UTF-8' ), $values );
			if ( $values ) {
				$out[ wc_attribute_label( $attribute->get_name(), $product ) ] = array( $values, self::mapped( $attribute->get_name() ) );
			}
		}
		return $out;
	}

	/**
	 * Amplía el marcado de producto de WooCommerce.
	 *
	 * @param mixed $markup  Marcado de WooCommerce.
	 * @param mixed $product Producto.
	 * @return mixed
	 */
	public static function product( mixed $markup, mixed $product ): mixed {
		if ( ! is_array( $markup ) || ! $product instanceof \WC_Product ) {
			return $markup;
		}
		$id = $product->get_id();

		if ( empty( $markup['brand'] ) ) {
			$brand = Support::brand( $product );
			if ( '' !== $brand ) {
				$markup['brand'] = array(
					'@type' => 'Brand',
					'name'  => $brand,
				);
			}
		}
		$what = Support::plain( (string) Support::meta( 'post', $id, 'what' ) );
		if ( '' !== $what && empty( $markup['description'] ) ) {
			$markup['description'] = $what;
		}

		$selected = isset( $markup['inProductGroupWithID'] );
		$varies   = $product->is_type( 'variable' ) ? array_map( 'sanitize_title', array_keys( $product->get_variation_attributes() ) ) : array();
		foreach ( $product->get_attributes() as $key => $attribute ) {
			if ( ! $attribute instanceof \WC_Product_Attribute || ! $attribute->get_visible() || in_array( sanitize_title( $attribute->get_name() ), $varies, true ) ) {
				continue;
			}
			$values = $attribute->is_taxonomy() ? wc_get_product_terms( $id, $attribute->get_name(), array( 'fields' => 'names' ) ) : $attribute->get_options();
			$text   = html_entity_decode( implode( ', ', $values ), ENT_QUOTES, 'UTF-8' );
			$prop   = self::mapped( $attribute->get_name() );
			if ( $prop && empty( $markup[ $prop ] ) ) {
				$markup[ $prop ] = $text;
			} else {
				$markup['additionalProperty'][] = array(
					'@type' => 'PropertyValue',
					'name'  => wc_attribute_label( $attribute->get_name(), $product ),
					'value' => $text,
				);
			}
		}

		if ( ! empty( $markup['offers'][0] ) ) {
			$markup['offers'][0] = self::offer( $markup['offers'][0], $product );
		}

		$video = self::video( $product );
		if ( $video ) {
			$markup['subjectOf'] = array_merge( isset( $markup['subjectOf'][0] ) ? $markup['subjectOf'] : array_filter( array( $markup['subjectOf'] ?? null ) ), array( $video ) );
		}

		if ( Options::on( 'schema_group' ) && ! $selected && $product instanceof \WC_Product_Variable ) {
			$markup = self::group( $markup, $product );
		}
		return $markup;
	}

	/**
	 * Completa una oferta con devoluciones, envío y estado.
	 *
	 * @param array       $offer   Oferta.
	 * @param \WC_Product $product Producto.
	 * @return array
	 */
	private static function offer( array $offer, \WC_Product $product ): array {
		$id                     = Support::either( $product->get_parent_id(), $product->get_id() );
		$offer['itemCondition'] = $offer['itemCondition'] ?? 'https://schema.org/NewCondition';
		$offer['availability']  = 'Discontinued' === Support::availability( $product ) ? 'https://schema.org/Discontinued' : $offer['availability'];
		$offer['seller']        = Options::on( 'schema_site' ) ? array( '@id' => self::id( 'organization' ) ) : $offer['seller'];
		$restock                = (string) Support::meta( 'post', $id, 'restock_date' );
		if ( $restock && $restock >= wp_date( 'Y-m-d' ) && ! $product->is_in_stock() ) {
			$offer['availabilityStarts'] = $restock;
		}
		$policy = self::return_policy();
		if ( $policy && empty( $offer['hasMerchantReturnPolicy'] ) ) {
			$offer['hasMerchantReturnPolicy'] = $policy;
		}
		if ( empty( $offer['shippingDetails'] ) && $product->needs_shipping() && 'Offer' === ( $offer['@type'] ?? '' ) ) {
			$details = Support::clean( self::shipping_details( (float) ( $offer['price'] ?? 0 ) ) );
			if ( $details ) {
				$offer['shippingDetails'] = $details;
			}
		}
		return $offer;
	}

	/**
	 * Producto variable → ProductGroup. Si varía por algo que schema.org no contempla, se deja como estaba.
	 *
	 * @param array                $markup  Marcado de WooCommerce.
	 * @param \WC_Product_Variable $product Producto.
	 * @return array
	 */
	private static function group( array $markup, \WC_Product_Variable $product ): array {
		$children = $product->get_visible_children();
		$varies   = array();
		foreach ( array_keys( $product->get_variation_attributes() ) as $name ) {
			$property = self::mapped( $name );
			if ( '' === $property ) {
				return $markup;
			}
			$varies[ wc_variation_attribute_name( $name ) ] = $property;
		}
		if ( ! $varies || ! $children || count( $children ) > (int) apply_filters( 'espx_seo_max_variants', 60 ) ) {
			return $markup;
		}
		$variants = array();
		foreach ( $children as $child ) {
			$variation = wc_get_product( $child );
			$price     = $variation ? Support::price( $variation ) : '';
			if ( '' === $price ) {
				continue;
			}
			$variant  = array(
				'@type'  => 'Product',
				'@id'    => $variation->get_permalink() . '#variant-' . $child,
				'name'   => html_entity_decode( wp_strip_all_tags( $variation->get_name() ), ENT_QUOTES, 'UTF-8' ),
				'sku'    => Support::either( $variation->get_sku(), (string) $child ),
				'gtin'   => method_exists( $variation, 'get_global_unique_id' ) ? $variation->get_global_unique_id() : '',
				'image'  => (string) wp_get_attachment_image_url( (int) $variation->get_image_id(), 'full' ),
				'offers' => self::offer(
					array(
						'@type'         => 'Offer',
						'price'         => $price,
						'priceCurrency' => self::currency(),
						'availability'  => 'https://schema.org/' . Support::availability( $variation ),
						'url'           => $variation->get_permalink(),
						'seller'        => array(
							'@type' => 'Organization',
							'name'  => Support::org_name(),
						),
					),
					$variation
				),
			);
			$complete = true;
			$values   = self::variation_values( $variation );
			foreach ( $varies as $property ) {
				$complete             = $complete && '' !== ( $values[ $property ] ?? '' );
				$variant[ $property ] = $values[ $property ] ?? '';
			}
			if ( ! $complete ) {
				return $markup; // Variación «cualquiera»: no se puede describir con precisión.
			}
			$variants[] = Support::clean( $variant );
		}
		if ( ! $variants ) {
			return $markup;
		}
		$markup['@type']          = 'ProductGroup';
		$markup['productGroupID'] = Support::either( $product->get_sku(), (string) $product->get_id() );
		$markup['variesBy']       = array_values( array_map( static fn( $p ) => 'https://schema.org/' . $p, array_unique( $varies ) ) );
		$markup['hasVariant']     = $variants;
		unset( $markup['offers'], $markup['sku'], $markup['gtin'], $markup['mpn'], $markup['potentialAction'] );
		return $markup;
	}

	/**
	 * Valores de una variación por propiedad de schema.org: array( 'color' => 'Rojo', 'size' => '42' ).
	 *
	 * @param \WC_Product_Variation $variation Variación.
	 * @return array
	 */
	public static function variation_values( \WC_Product_Variation $variation ): array {
		$out = array();
		foreach ( $variation->get_variation_attributes() as $key => $value ) {
			$property = self::mapped( $key );
			if ( '' === $property ) {
				continue;
			}
			$taxonomy         = urldecode( substr( $key, 10 ) );
			$term             = taxonomy_exists( $taxonomy ) ? get_term_by( 'slug', $value, $taxonomy ) : null;
			$out[ $property ] = $term ? html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) : (string) $value;
		}
		return $out;
	}

	/**
	 * Vídeo del producto.
	 *
	 * @param \WC_Product $product Producto.
	 * @return array
	 */
	private static function video( \WC_Product $product ): array {
		$id   = $product->get_id();
		$url  = (string) Support::meta( 'post', $id, 'video_url' );
		$date = (string) Support::meta( 'post', $id, 'video_date' );
		if ( ! $url || ! $date ) {
			return array(); // Sin fecha, Google considera el marcado incompleto.
		}
		$thumb = (string) Support::meta( 'post', $id, 'video_thumb' );
		$yt    = Performance::youtube_id( $url );
		if ( ! $thumb ) {
			$thumb = $yt ? "https://i.ytimg.com/vi/{$yt}/hqdefault.jpg" : (string) wp_get_attachment_image_url( (int) $product->get_image_id(), 'full' );
		}
		$time = array_map( 'intval', array_reverse( explode( ':', (string) Support::meta( 'post', $id, 'video_duration' ) ) ) );
		$file = (bool) preg_match( '/\.(mp4|webm|mov|m4v)$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) );
		return Support::clean(
			array(
				'@type'        => 'VideoObject',
				'name'         => Support::either( Support::meta( 'post', $id, 'video_name' ), $product->get_name() ),
				'description'  => Support::either( Support::plain( (string) Support::meta( 'post', $id, 'what' ) ), $product->get_name() ),
				'thumbnailUrl' => $thumb,
				'uploadDate'   => wp_date( 'c', strtotime( $date . ' 12:00' ) ),
				'duration'     => array_sum( $time ) ? sprintf( 'PT%dM%dS', ( $time[2] ?? 0 ) * 60 + ( $time[1] ?? 0 ), $time[0] ) : '',
				'embedUrl'     => $file ? '' : ( $yt ? "https://www.youtube.com/embed/{$yt}" : $url ),
				'contentUrl'   => $file ? $url : '',
			)
		);
	}

	/**
	 * FAQPage solo con las preguntas que realmente se han pintado en la página.
	 */
	public static function faq(): void {
		$rows = Content::rendered_faq();
		if ( ! $rows || ! Options::on( 'schema_faq' ) || is_paged() ) {
			return;
		}
		$items = array();
		foreach ( $rows as $row ) {
			$items[] = array(
				'@type'          => 'Question',
				'name'           => $row['q'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => wp_kses_post( $row['a'] ),
				),
			);
		}
		Support::jsonld(
			array(
				'@context'   => 'https://schema.org',
				'@type'      => 'FAQPage',
				'@id'        => Meta::canonical() . '#faq',
				'mainEntity' => $items,
			)
		);
	}
}
