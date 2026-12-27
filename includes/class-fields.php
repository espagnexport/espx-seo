<?php
/**
 * Definición declarativa de todos los ajustes y metadatos.
 *
 * @package EspxSeo
 */

namespace Espx\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Definición declarativa de todos los ajustes y metadatos.
 *
 * Cada campo: type, label, help, default, options, cols (repetidores), ref (volumen y página del ebook), i18n.
 * El formulario, la sanitización y los valores por defecto se derivan de aquí.
 */
final class Fields {

	/**
	 * Grupos de ajustes ya construidos.
	 *
	 * @var array|null
	 */
	private static ?array $tabs = null;

	/**
	 * Ajustes cuyo valor por defecto es un texto y depende del idioma del sitio.
	 */
	public const TEXT_DEFAULTS = array( 'desc_product_cat', 'crumbs_home' );

	/**
	 * Olvida los textos preparados para volver a construirlos en otro idioma.
	 */
	public static function flush(): void {
		self::$tabs = null;
	}

	/**
	 * Grupos de ajustes con sus campos.
	 *
	 * @return array
	 */
	public static function tabs(): array {
		if ( null !== self::$tabs ) {
			return self::$tabs;
		}
		/* translators: keep the words between % signs as they are. */
		$vars = __( 'Variables: %title% %term% %sitename% %sep% %category% %brand% %price% %count% %brands% %benefit% %excerpt% %year% %month%. Anything in [square brackets] is left out if one of its variables is empty.', 'espx-seo' ); // phpcs:ignore WordPress.WP.I18n -- Los % rodean variables del plugin, no son marcas de sprintf().

		$tabs       = array(
			'metas'       => array(
				'title'  => __( 'Titles and metadata', 'espx-seo' ),
				'intro'  => __( 'Templates so that no URL ends up empty or duplicated. Whatever you write on each product, page or category always overrides the template.', 'espx-seo' ),
				'fields' => array(
					'sep'               => array(
						'select',
						__( 'Separator', 'espx-seo' ),
						'',
						'|',
						array(
							'|' => '|',
							'–' => '–',
							'-' => '-',
							'·' => '·',
						),
						'V2 p.64',
					),
					'benefit'           => array( 'text', __( 'Distinctive benefit', 'espx-seo' ), /* translators: keep %benefit% as it is. */ __( 'Used as %benefit%. Example: “24-hour delivery”. It must be true for the whole store.', 'espx-seo' ), '', null, 'V2 p.64', true ),
					'autofit'           => array( 'check', __( 'Fit titles to 60 characters', 'espx-seo' ), __( 'If the template is too long, it drops the benefit first and then the site name.', 'espx-seo' ), 1, null, 'V1 p.75' ),
					'home_title'        => array( 'text', __( 'Home page title', 'espx-seo' ), $vars, '%sitename%[ %sep% %benefit%]', null, 'V1 p.75', true ),
					'home_desc'         => array( 'area', __( 'Home page description', 'espx-seo' ), __( 'Up to 160 characters: what you sell, to whom and why you.', 'espx-seo' ), '', null, 'V1 p.75', true ),
					'title_product'     => array( 'text', __( 'Product title', 'espx-seo' ), '', '%title%[ %brand%][ – %benefit%] %sep% %sitename%', null, 'V1 p.80', true ),
					'desc_product'      => array( 'area', __( 'Product description', 'espx-seo' ), '', '%excerpt%', null, 'V1 p.81', true ),
					'title_product_cat' => array( 'text', __( 'Product category title', 'espx-seo' ), '', '%term%[ – %benefit%] %sep% %sitename%', null, 'V2 p.64', true ),
					'desc_product_cat'  => array( 'area', __( 'Product category description', 'espx-seo' ), '', Languages::site_text( /* translators: keep the words between % signs and the square brackets as they are */ __( 'Shop %term% online.[ Choose from %count% products][ by %brands%].[ %benefit%.]', 'espx-seo' ), 'Shop %term% online.[ Choose from %count% products][ by %brands%].[ %benefit%.]' ), null, 'V2 p.64', true ), // phpcs:ignore WordPress.WP.I18n -- Los % rodean variables del plugin, no son marcas de sprintf().
					'title_page'        => array( 'text', __( 'Page title', 'espx-seo' ), '', '%title% %sep% %sitename%', null, '', true ),
					'desc_page'         => array( 'area', __( 'Page description', 'espx-seo' ), '', '%excerpt%', null, '', true ),
					'title_post'        => array( 'text', __( 'Post title', 'espx-seo' ), '', '%title% %sep% %sitename%', null, '', true ),
					'desc_post'         => array( 'area', __( 'Post description', 'espx-seo' ), '', '%excerpt%', null, '', true ),
					'title_tax'         => array( 'text', __( 'Title of other categories and tags', 'espx-seo' ), '', '%term% %sep% %sitename%', null, '', true ),
					'desc_tax'          => array( 'area', __( 'Description of other categories and tags', 'espx-seo' ), '', '%excerpt%', null, '', true ),
					'og'                => array( 'check', __( 'Sharing tags (Open Graph and X)', 'espx-seo' ), '', 1, null, 'V1 p.102' ),
					'og_image'          => array( 'url', __( 'Default social image', 'espx-seo' ), __( 'URL of a 1200 × 630 px image.', 'espx-seo' ), '' ),
					'verify_google'     => array( 'text', __( 'Google Search Console verification', 'espx-seo' ), __( 'Only the code in the content attribute.', 'espx-seo' ), '', null, 'V1 p.65' ),
					'verify_bing'       => array( 'text', __( 'Bing Webmaster Tools verification', 'espx-seo' ), __( 'Only the code.', 'espx-seo' ), '', null, 'V2 p.85' ),
				),
			),
			'indexing'    => array(
				'title'  => __( 'Indexing', 'espx-seo' ),
				'intro'  => __( 'What deserves to be in the index. Important pages are indexed; secondary ones carry noindex and can still be crawled, so that the search engine can read the instruction.', 'espx-seo' ),
				'fields' => array(
					'noindex_date'        => array( 'check', __( 'Noindex date archives', 'espx-seo' ), '', 1, null, 'V1 p.72' ),
					'noindex_author'      => array( 'check', __( 'Noindex author archives', 'espx-seo' ), __( 'Leave it off if you use author pages to strengthen EEAT.', 'espx-seo' ), 0, null, 'V1 p.90' ),
					'noindex_tag'         => array( 'check', __( 'Noindex blog tags', 'espx-seo' ), '', 1, null, 'V1 p.41' ),
					'noindex_product_tag' => array( 'check', __( 'Noindex product tags', 'espx-seo' ), __( 'You can force the indexing of a specific tag from its edit screen.', 'espx-seo' ), 1, null, 'V1 p.41' ),
					'noindex_paged'       => array( 'check', __( 'Noindex from page 2 onwards', 'espx-seo' ), __( 'Not recommended as a rule: each page has a canonical to itself. Turn it on only if paginated listings create noise.', 'espx-seo' ), 0, null, 'V1 p.58 · V2 p.91' ),
					'min_products'        => array( 'number', __( 'Minimum items to index a category', 'espx-seo' ), __( 'Categories or tags with fewer items carry noindex until they fill up.', 'espx-seo' ), 1, null, 'V2 p.68' ),
					'noindex_pages'       => array( 'pages', __( 'Pages with no search value', 'espx-seo' ), __( 'Legal notice, privacy, cookies, terms. WooCommerce already excludes cart, checkout and account.', 'espx-seo' ), array(), null, 'V1 p.72' ),
					'attachment_redirect' => array( 'check', __( 'Redirect attachment pages to their content', 'espx-seo' ), '', 1, null, 'V1 p.72' ),
					'h_facets'            => array( 'heading', __( 'Facets, filters and parameters', 'espx-seo' ) ),
					'facet_policy'        => array(
						'select',
						__( 'Filtered URLs with no SEO value', 'espx-seo' ),
						__( 'A single signal is applied, never both at once, to avoid contradictions.', 'espx-seo' ),
						'noindex',
						array(
							'noindex'   => __( 'noindex, follow', 'espx-seo' ),
							'canonical' => __( 'canonical to the base category', 'espx-seo' ),
						),
						'V1 p.37 · V2 p.91',
					),
					'facet_params'        => array( 'area', __( 'Filter parameters', 'espx-seo' ), __( 'One per line. End with * to indicate a prefix. Add those of your filter plugin here.', 'espx-seo' ), "filter_*\nquery_type_*\nmin_price\nmax_price\nrating_filter\nstock_status\non_sale", null, 'V2 p.90' ),
					'cosmetic_params'     => array( 'area', __( 'Sorting and view parameters', 'espx-seo' ), __( 'They always point with a canonical to the same page without the parameter.', 'espx-seo' ), "orderby\norder\nper_page\nview\ndisplay", null, 'V2 p.92' ),
					'facet_nofollow'      => array( 'check', __( 'nofollow on non-indexable filter links', 'espx-seo' ), __( 'WooCommerce already adds it; here it is removed from strategic facets.', 'espx-seo' ), 1, null, 'V2 p.69' ),
					'facets'              => array(
						'rows',
						__( 'Indexable strategic facets', 'espx-seo' ),
						__( 'Combinations with demand, stock and their own content: they have their own title, description and canonical, and are included in the sitemap. Example URL: /category/shoes/?filter_color=red', 'espx-seo' ),
						array(),
						array(
							'url'   => array( 'text', __( 'URL with the filter', 'espx-seo' ) ),
							'h1'    => array( 'text', __( 'Heading (H1)', 'espx-seo' ) ),
							'title' => array( 'text', __( 'SEO title', 'espx-seo' ) ),
							'desc'  => array( 'area', __( 'Meta description', 'espx-seo' ) ),
							'intro' => array( 'area', __( 'Page text', 'espx-seo' ) ),
						),
						'V1 p.57 · V2 p.90',
					),
					'facet_min'           => array( 'number', __( 'Minimum products in an indexable facet', 'espx-seo' ), __( 'Below that it goes back to noindex automatically.', 'espx-seo' ), 3, null, 'V2 p.91' ),
				),
			),
			'crawl'       => array(
				'title'  => __( 'Crawling and bots', 'espx-seo' ),
				'intro'  => __( 'robots.txt controls crawling, not indexing. A bot blocked here can’t read a noindex.', 'espx-seo' ),
				'fields' => array(
					'robots_manage'   => array( 'check', __( 'Manage robots.txt from here', 'espx-seo' ), __( 'Only works if there is no physical robots.txt file.', 'espx-seo' ), 1, null, 'V1 p.63' ),
					'robots_params'   => array( 'area', __( 'Parameters that should not be crawled', 'espx-seo' ), __( 'Specific rules, never a generic “?*”. Don’t enter filters that carry noindex here.', 'espx-seo' ), "add-to-cart\nadd_to_wishlist\nremove_item\nreplytocom", null, 'V1 p.64' ),
					'robots_extra'    => array( 'area', __( 'Additional rules', 'espx-seo' ), __( 'Added to the User-agent: * group. Example: Disallow: /internal/', 'espx-seo' ), '', null, 'V1 p.63' ),
					'h_ai'            => array( 'heading', __( 'AI bots and answer engines', 'espx-seo' ) ),
					'bots_search'     => array( 'check', __( 'Allow AI search bots', 'espx-seo' ), __( 'OAI-SearchBot, Claude-SearchBot, PerplexityBot. Blocking them keeps you out of their cited answers.', 'espx-seo' ), 1, null, 'V2 p.85' ),
					'bots_user'       => array( 'check', __( 'Allow visits requested by a user', 'espx-seo' ), __( 'ChatGPT-User, Claude-User, Perplexity-User. Some operators warn that they may not follow robots.txt.', 'espx-seo' ), 1, null, 'V2 p.84' ),
					'bots_training'   => array( 'check', __( 'Allow training bots', 'espx-seo' ), __( 'GPTBot, ClaudeBot, Google-Extended, CCBot and similar. It is a business decision: it does not affect your ranking on Google. When off, robots.txt also carries the shared signal of OpenAI, Google, Microsoft and Anthropic.', 'espx-seo' ), 1, null, 'V2 p.83' ),
					'bot_log'         => array( 'check', __( 'Count bot visits and traffic from AI assistants', 'espx-seo' ), __( 'Daily totals only, no IP addresses or personal data. With full-page caching the count is lower than reality.', 'espx-seo' ), 1, null, 'V2 p.118' ),
					'h_indexnow'      => array( 'heading', 'IndexNow' ),
					'indexnow_on'     => array( 'check', __( 'Notify Bing and other search engines of changes', 'espx-seo' ), __( 'Sends the addresses of published, modified or removed pages to IndexNow a few minutes after the change. Google does not take part. Leave it off if another plugin already does it.', 'espx-seo' ), 0 ),
					'h_sitemap'       => array( 'heading', __( 'Sitemap', 'espx-seo' ) ),
					'sitemap_on'      => array( 'check', __( 'Clean up the WordPress sitemap', 'espx-seo' ), __( 'Only canonical, indexable URLs: no users, noindex, empty categories, or hidden or retired products.', 'espx-seo' ), 1, null, 'V1 p.63 · V2 p.92' ),
					'sitemap_exclude' => array( 'types', __( 'Excluded types and taxonomies', 'espx-seo' ), '', array( 'post_tag', 'product_tag' ), null, 'V2 p.92' ),
				),
			),
			'entity'      => array(
				'title'  => __( 'Entity and trust', 'espx-seo' ),
				'intro'  => __( 'Who is behind the website. These details must match your Google Business Profile, LinkedIn and directories letter for letter.', 'espx-seo' ),
				'fields' => array(
					'org_type'         => array(
						'select',
						__( 'Entity type', 'espx-seo' ),
						'',
						'Organization',
						array(
							'Organization'        => __( 'Organization', 'espx-seo' ),
							'OnlineStore'         => __( 'Online store', 'espx-seo' ),
							'Store'               => __( 'Physical store', 'espx-seo' ),
							'LocalBusiness'       => __( 'Local business', 'espx-seo' ),
							'ProfessionalService' => __( 'Professional service', 'espx-seo' ),
						),
						'V1 p.77',
					),
					'org_name'         => array( 'text', __( 'Trade name', 'espx-seo' ), __( 'If left empty, the site title is used.', 'espx-seo' ), '', null, 'V2 p.17' ),
					'org_legal'        => array( 'text', __( 'Legal name', 'espx-seo' ), '', '', null, 'V2 p.17' ),
					'org_desc'         => array( 'area', __( 'Company description', 'espx-seo' ), __( 'One or two specific sentences: what you do, for whom and where.', 'espx-seo' ), '', null, 'V2 p.17', true ),
					'org_logo'         => array( 'url', __( 'Logo URL', 'espx-seo' ), __( 'If left empty, the theme logo is used.', 'espx-seo' ), '', null, 'V2 p.95' ),
					'org_vat'          => array( 'text', __( 'VAT number', 'espx-seo' ), '', '' ),
					'org_founded'      => array( 'text', __( 'Year founded', 'espx-seo' ), '', '' ),
					'org_street'       => array( 'text', __( 'Street and number', 'espx-seo' ), '', '', null, 'V2 p.17' ),
					'org_zip'          => array( 'text', __( 'Postal code', 'espx-seo' ), '', '' ),
					'org_city'         => array( 'text', __( 'Town or city', 'espx-seo' ), '', '' ),
					'org_region'       => array( 'text', __( 'Province or region', 'espx-seo' ), '', '' ),
					'org_country'      => array( 'text', __( 'Country (2-letter code)', 'espx-seo' ), '', 'ES' ),
					'org_phone'        => array( 'text', __( 'Phone', 'espx-seo' ), __( 'With international prefix.', 'espx-seo' ), '', null, 'V2 p.17' ),
					'org_email'        => array( 'text', __( 'Customer service email', 'espx-seo' ), '', '' ),
					'org_langs'        => array( 'text', __( 'Customer service languages', 'espx-seo' ), __( 'Codes separated by commas: es, fr', 'espx-seo' ), '' ),
					'org_social'       => array( 'area', __( 'Official profiles', 'espx-seo' ), __( 'One URL per line: LinkedIn, Instagram, YouTube, Business Profile, directories.', 'espx-seo' ), '', null, 'V1 p.102 · V2 p.115' ),
					'h_policy'         => array( 'heading', __( 'Returns and shipping', 'espx-seo' ) ),
					'return_type'      => array(
						'select',
						__( 'Returns policy', 'espx-seo' ),
						'',
						'',
						array(
							''          => __( 'Not declared', 'espx-seo' ),
							'finite'    => __( 'Limited period', 'espx-seo' ),
							'none'      => __( 'Not accepted', 'espx-seo' ),
							'unlimited' => __( 'No time limit', 'espx-seo' ),
						),
						'V2 p.108',
					),
					'return_days'      => array( 'number', __( 'Days to return', 'espx-seo' ), '', 14 ),
					'return_fees'      => array(
						'select',
						__( 'Return cost', 'espx-seo' ),
						'',
						'customer',
						array(
							'free'     => __( 'Free', 'espx-seo' ),
							'customer' => __( 'Paid by the customer', 'espx-seo' ),
							'fixed'    => __( 'Fixed amount', 'espx-seo' ),
						),
					),
					'return_cost'      => array( 'text', __( 'Fixed return amount', 'espx-seo' ), '', '' ),
					'return_countries' => array( 'text', __( 'Countries where it applies', 'espx-seo' ), __( 'Codes separated by commas: ES, FR, PT', 'espx-seo' ), 'ES' ),
					'return_url'       => array( 'url', __( 'Returns policy page', 'espx-seo' ), '', '' ),
					'shipping'         => array(
						'rows',
						__( 'Shipping rates', 'espx-seo' ),
						__( 'One row per destination. They must match what the cart charges.', 'espx-seo' ),
						array(),
						array(
							'countries' => array( 'text', __( 'Countries (ES, FR…)', 'espx-seo' ) ),
							'rate'      => array( 'text', __( 'Cost', 'espx-seo' ) ),
							'free_from' => array( 'text', __( 'Free from', 'espx-seo' ) ),
							'handling'  => array( 'text', __( 'Handling in days (0-1)', 'espx-seo' ) ),
							'transit'   => array( 'text', __( 'Transit in days (2-4)', 'espx-seo' ) ),
						),
						'V2 p.94',
					),
					'h_eeat'           => array( 'heading', __( 'Authorship and reliability signals', 'espx-seo' ) ),
					'author_box'       => array( 'check', __( 'Author box on posts', 'espx-seo' ), __( 'Fill it in under Users → Profile.', 'espx-seo' ), 1, null, 'V1 p.90 · V2 p.45' ),
					'show_updated'     => array( 'check', __( 'Show the update date on posts', 'espx-seo' ), '', 1, null, 'V2 p.45' ),
					'trust_lines'      => array( 'area', __( 'Guarantees on the product page', 'espx-seo' ), __( 'One per line, next to the buy button: shipping, returns, secure payment, support.', 'espx-seo' ), '', null, 'V1 p.90', true ),
				),
			),
			'pages'       => array(
				'title'  => __( 'Key pages', 'espx-seo' ),
				'intro'  => __( 'Where each trust page of your website is. The plugin tries to recognize them by name; if yours is called something else, paste its URL here or choose it from the list. They are used in the checklist and in the structured data.', 'espx-seo' ),
				'fields' => array(
					'page_about'    => array( 'own_page', __( 'About us', 'espx-seo' ), __( 'Activity, team and history of the company.', 'espx-seo' ), '', null, 'V1 p.90 · V2 p.17' ),
					'page_contact'  => array( 'own_page', __( 'Contact', 'espx-seo' ), '', '', null, 'V1 p.90' ),
					'page_privacy'  => array( 'own_page', __( 'Privacy', 'espx-seo' ), '', '', null, 'V1 p.90' ),
					'page_returns'  => array( 'own_page', __( 'Returns', 'espx-seo' ), __( 'It is also linked from the returns policy if you haven’t entered another one.', 'espx-seo' ), '', null, 'V2 p.108' ),
					'page_shipping' => array( 'own_page', __( 'Shipping', 'espx-seo' ), '', '', null, 'V1 p.90' ),
					'page_faq'      => array( 'own_page', __( 'Frequently asked questions', 'espx-seo' ), __( 'The general page, if you have one.', 'espx-seo' ), '', null, 'V1 p.86' ),
				),
			),
			'schema'      => array(
				'title'  => __( 'Structured data', 'espx-seo' ),
				'intro'  => __( 'A single JSON-LD graph with linked entities. On product pages it extends WooCommerce’s markup instead of duplicating it, and takes price and stock from the same place as the page.', 'espx-seo' ),
				'fields' => array(
					'schema_site'      => array( 'check', __( 'Organization, website and page', 'espx-seo' ), '', 1, null, 'V1 p.77 · V2 p.95' ),
					'schema_search'    => array( 'check', __( 'Include the site search (SearchAction)', 'espx-seo' ), __( 'Google removed the sitelinks search box at the end of 2024; it is still valid and useful for other systems.', 'espx-seo' ), 1, null, 'V1 p.77' ),
					'schema_crumbs'    => array( 'check', __( 'Breadcrumbs (BreadcrumbList)', 'espx-seo' ), '', 1, null, 'V1 p.37 · V2 p.95' ),
					'schema_article'   => array( 'check', __( 'Article with author', 'espx-seo' ), '', 1, null, 'V2 p.45' ),
					'schema_list'      => array( 'check', __( 'Product listings (ItemList)', 'espx-seo' ), '', 1, null, 'V1 p.79' ),
					'schema_product'   => array( 'check', __( 'Extend WooCommerce’s Product', 'espx-seo' ), __( 'Brand, attributes, returns policy, shipping, video and retired status.', 'espx-seo' ), 1, null, 'V1 p.82 · V2 p.94' ),
					'schema_group'     => array( 'check', __( 'Variable products as ProductGroup', 'espx-seo' ), __( 'Each variation with its own price, stock and GTIN. Only if it varies by color, size, material or pattern.', 'espx-seo' ), 1, null, 'V2 p.108' ),
					'schema_faq'       => array( 'check', __( 'FAQs (FAQPage)', 'espx-seo' ), __( 'Google stopped showing this rich result in May 2026. It is kept for semantic clarity, with no promise of visibility. Questions written with the Details and Accordion blocks are included if they end with a question mark.', 'espx-seo' ), 1, null, 'V2 p.66' ),
					'brand_attributes' => array( 'text', __( 'Attributes that contain the brand', 'espx-seo' ), __( 'If you don’t use WooCommerce’s Brands taxonomy. Example: brand, maker', 'espx-seo' ), 'marca, marque, brand' ),
					'brand_own'        => array( 'check', __( 'Use my company as the brand if the product has none', 'espx-seo' ), __( 'Only for manufacturers or own brands.', 'espx-seo' ), 0 ),
				),
			),
			'catalog'     => array(
				'title'  => __( 'Catalog and stock', 'espx-seo' ),
				'intro'  => __( 'What to do with each product when it sells out or is retired, without losing the authority its URL has built up.', 'espx-seo' ),
				'woo'    => true,
				'fields' => array(
					'stock_last'      => array( 'check', __( 'Out-of-stock products at the end of the listing', 'espx-seo' ), __( 'They are still linked but give way to what can be bought.', 'espx-seo' ), 1, null, 'V1 p.92' ),
					'stock_notice'    => array( 'check', __( 'Announce restocking or retirement on the product page', 'espx-seo' ), '', 1, null, 'V1 p.92' ),
					'stock_alt'       => array( 'number', __( 'Alternatives on out-of-stock product pages', 'espx-seo' ), __( 'Number of available products suggested. 0 to show none.', 'espx-seo' ), 4, null, 'V1 p.93' ),
					'retire_days'     => array( 'number', __( 'Days before redirecting a discontinued product', 'espx-seo' ), __( 'The product page stays visible with alternatives and then sends a 301 to its destination. 0 to never redirect.', 'espx-seo' ), 180, null, 'V1 p.93' ),
					'h_modules'       => array( 'heading', __( 'Modules on categories and product pages', 'espx-seo' ) ),
					'auto_modules'    => array( 'check', __( 'Insert the modules automatically', 'espx-seo' ), __( 'Works with classic and block themes. A module placed by hand with its shortcode is not repeated. If you use Elementor, turn this off.', 'espx-seo' ), 1, null, 'V2 p.65' ),
					'related_cats'    => array( 'number', __( 'Related categories per page', 'espx-seo' ), __( 'Manual ones first, by weight; then subcategories and sibling categories. 0 to show none.', 'espx-seo' ), 6, null, 'V2 p.63' ),
					'selection'       => array(
						'select',
						__( 'Default selection block', 'espx-seo' ),
						__( 'It can be changed on each category.', 'espx-seo' ),
						'',
						array(
							''           => __( 'None', 'espx-seo' ),
							'popularity' => __( 'Best sellers', 'espx-seo' ),
							'rating'     => __( 'Top rated', 'espx-seo' ),
							'date'       => __( 'New arrivals', 'espx-seo' ),
							'sale'       => __( 'On sale', 'espx-seo' ),
						),
						'V2 p.65',
					),
					'product_summary' => array( 'check', __( '“In short” block on the product page', 'espx-seo' ), __( 'What it is, who it is for, use and key facts: self-contained sentences an assistant can quote.', 'espx-seo' ), 1, null, 'V2 p.96' ),
					'h_feed'          => array( 'heading', __( 'Product feed', 'espx-seo' ) ),
					'feed_on'         => array( 'check', __( 'Turn on the feed for Merchant Center', 'espx-seo' ), __( 'It uses the same data as the product page and the markup, so they don’t contradict each other.', 'espx-seo' ), 0, null, 'V2 p.108' ),
					'feed_minutes'    => array( 'number', __( 'Feed cache minutes', 'espx-seo' ), '', 60 ),
				),
			),
			'content'     => array(
				'title'  => __( 'Content and URLs', 'espx-seo' ),
				'intro'  => __( 'Automatic housekeeping: slugs, images, breadcrumbs and site search.', 'espx-seo' ),
				'fields' => array(
					'crumbs_home'   => array( 'text', __( 'Text of the first breadcrumb', 'espx-seo' ), '', Languages::site_text( /* translators: first item of the breadcrumbs */ __( 'Home', 'espx-seo' ), 'Home' ), null, 'V1 p.78', true ),
					'crumbs_auto'   => array( 'check', __( 'Show breadcrumbs on posts and pages', 'espx-seo' ), __( 'In the store, the theme’s breadcrumbs are kept. You can also use [espx_breadcrumbs].', 'espx-seo' ), 0, null, 'V1 p.37' ),
					'slug_clean'    => array( 'check', __( 'Remove stop words from new slugs', 'espx-seo' ), __( 'Of, for, with, de, para, le, pour… It never touches a URL that is already published.', 'espx-seo' ), 1, null, 'V1 p.57' ),
					'slug_redirect' => array( 'check', __( 'Automatic 301 when a published URL changes', 'espx-seo' ), '', 1, null, 'V1 p.69' ),
					'log_404'       => array( 'check', __( 'Log 404 errors', 'espx-seo' ), '', 1, null, 'V1 p.73' ),
					'h_images'      => array( 'heading', __( 'Images', 'espx-seo' ) ),
					'img_alt'       => array( 'check', __( 'Fill in empty alt text', 'espx-seo' ), __( 'With the name of the product or content. It is no substitute for a good handwritten alt text.', 'espx-seo' ), 1, null, 'V1 p.81' ),
					'img_rename'    => array( 'check', __( 'Clean up file names on upload', 'espx-seo' ), '', 1, null, 'V1 p.81' ),
					'img_webp'      => array( 'check', __( 'Generate new sizes in WebP', 'espx-seo' ), __( 'Only affects images you upload from now on.', 'espx-seo' ), 0, null, 'V1 p.50 · V2 p.100' ),
					'img_max'       => array( 'number', __( 'Maximum image width (px)', 'espx-seo' ), __( 'WordPress scales down anything above this size. 0 to keep the WordPress value (2560).', 'espx-seo' ), 0, null, 'V1 p.51' ),
					'h_search'      => array( 'heading', __( 'Site search', 'espx-seo' ) ),
					'search_log'    => array( 'check', __( 'Log searches and searches with no results', 'espx-seo' ), __( 'No IP address or user. Texts that look like emails or phone numbers are discarded.', 'espx-seo' ), 1, null, 'V1 p.38' ),
					'synonyms'      => array( 'area', __( 'Synonyms and typos', 'espx-seo' ), __( 'One rule per line: what people type = what is in the catalog. Example: jumper = sweater', 'espx-seo' ), '', null, 'V1 p.38' ),
				),
			),
			'performance' => array(
				'title'  => __( 'Performance', 'espx-seo' ),
				'intro'  => __( 'Safe trims. They don’t replace your cache plugin: use both, and measure before and after.', 'espx-seo' ),
				'fields' => array(
					'perf_emojis'    => array( 'check', __( 'Remove the emoji script', 'espx-seo' ), '', 1, null, 'V1 p.52' ),
					'perf_embeds'    => array( 'check', __( 'Remove the WordPress embed script', 'espx-seo' ), '', 0, null, 'V1 p.52' ),
					'perf_youtube'   => array( 'check', __( 'YouTube videos with a thumbnail', 'espx-seo' ), __( 'The player loads on click.', 'espx-seo' ), 0, null, 'V1 p.53' ),
					'perf_fragments' => array( 'check', __( 'WooCommerce scripts only where needed', 'espx-seo' ), __( 'Removes them from pages without a store. Check it if you have a mini cart in the header.', 'espx-seo' ), 0, null, 'V1 p.52' ),
					'perf_fonts'     => array( 'check', __( 'Don’t load external Google Fonts', 'espx-seo' ), __( 'Turn it on only if you host them locally; otherwise the system font will be used.', 'espx-seo' ), 0, null, 'V1 p.53' ),
					'perf_defer'     => array( 'area', __( 'Deferred scripts', 'espx-seo' ), __( 'One handle or part of the URL per line.', 'espx-seo' ), '', null, 'V2 p.101' ),
					'perf_rules'     => array(
						'rows',
						__( 'Third-party scripts by page', 'espx-seo' ),
						__( 'Pixels, chats and maps only where they are useful. Works with scripts enqueued by the theme or plugins.', 'espx-seo' ),
						array(),
						array(
							'match' => array( 'text', __( 'Handle or part of the URL', 'espx-seo' ) ),
							'where' => array(
								'select',
								__( 'Load only on', 'espx-seo' ),
								array(
									'checkout' => __( 'Cart and checkout', 'espx-seo' ),
									'shop'     => __( 'Store and product pages', 'espx-seo' ),
									'front'    => __( 'Home page', 'espx-seo' ),
									'pages'    => __( 'Specific pages (IDs)', 'espx-seo' ),
									'never'    => __( 'Never', 'espx-seo' ),
								),
							),
							'ids'   => array( 'text', 'IDs' ),
						),
						'V1 p.53',
					),
					'h_db'           => array( 'heading', __( 'Database', 'espx-seo' ) ),
					'db_revisions'   => array( 'number', __( 'Revisions kept per item', 'espx-seo' ), __( '-1 keeps the WordPress value.', 'espx-seo' ), -1, null, 'V1 p.52' ),
					'db_weekly'      => array( 'check', __( 'Automatic weekly cleanup', 'espx-seo' ), __( 'Expired transients, spam, auto-drafts and surplus revisions. Make a backup before turning it on.', 'espx-seo' ), 0, null, 'V1 p.52' ),
					'psi_key'        => array( 'text', __( 'PageSpeed Insights API key', 'espx-seo' ), __( 'To measure LCP, CLS and INP from Measurements. It is free on Google Cloud.', 'espx-seo' ), '', null, 'V2 p.99' ),
				),
			),
			'ai'          => array(
				'title'  => __( 'AI assistance', 'espx-seo' ),
				'intro'  => __( 'Adds “Suggest with AI” buttons to posts, pages, products and categories, and recommendations to the audit. It uses the AI provider you have connected in WordPress, which charges you for its use.', 'espx-seo' ),
				'fields' => array(
					'ai_on'    => array( 'check', __( 'Show the AI buttons', 'espx-seo' ), __( 'Content is only sent when someone presses a button. Only the texts of that page are sent, never orders or customer data.', 'espx-seo' ), 1 ),
					'ai_limit' => array( 'number', __( 'Maximum requests per day', 'espx-seo' ), __( 'For the whole website, to keep the cost under control.', 'espx-seo' ), 50 ),
					'ai_notes' => array( 'area', __( 'What the AI should know about you', 'espx-seo' ), __( 'What you sell, to whom, the tone you use and the words you avoid. Sent with every suggestion.', 'espx-seo' ), '' ),
				),
			),
			'advanced'    => array(
				'title'  => __( 'Advanced', 'espx-seo' ),
				'intro'  => __( 'Compatibility and data.', 'espx-seo' ),
				'fields' => array(
					'force_head'  => array( 'check', __( 'Output metadata and markup even if there is another SEO plugin', 'espx-seo' ), __( 'It duplicates tags. Use it only during a controlled migration.', 'espx-seo' ), 0 ),
					'delete_data' => array( 'check', __( 'Delete all data on uninstall', 'espx-seo' ), __( 'Includes titles, FAQs and redirects.', 'espx-seo' ), 0 ),
				),
			),
		);
		self::$tabs = (array) apply_filters( 'espx_seo_tabs', $tabs );
		return self::$tabs;
	}

	/**
	 * Normaliza la forma corta (posicional) de un campo.
	 *
	 * @param array $f Definición del campo.
	 * @return array
	 */
	public static function field( array $f ): array {
		$rows = 'rows' === $f[0];
		return array(
			'type'    => $f[0],
			'label'   => $f[1] ?? '',
			'help'    => $f[2] ?? '',
			'default' => $f[3] ?? '',
			'options' => $rows ? array() : (array) ( $f[4] ?? array() ),
			'cols'    => $rows ? (array) ( $f[4] ?? array() ) : array(),
			'ref'     => $f[5] ?? '',
			'i18n'    => ! empty( $f[6] ),
		);
	}

	/**
	 * Valores por defecto de los ajustes.
	 *
	 * @return array
	 */
	public static function defaults(): array {
		$out = array();
		foreach ( self::tabs() as $tab ) {
			foreach ( $tab['fields'] as $key => $f ) {
				if ( 'heading' !== $f[0] ) {
					$out[ $key ] = $f[3] ?? '';
				}
			}
		}
		return $out;
	}

	/**
	 * Ajustes cuyo texto se puede traducir.
	 *
	 * @return array
	 */
	public static function translatable(): array {
		$out = array();
		foreach ( self::tabs() as $tab ) {
			foreach ( $tab['fields'] as $key => $f ) {
				if ( ! empty( $f[6] ) ) {
					$out[] = $key;
				}
			}
		}
		return $out;
	}

	/**
	 * Metadatos por contenido. $context: post, product, page o el nombre de una taxonomía.
	 *
	 * @param string $kind    Clase de objeto o de visita.
	 * @param string $context Tipo de contenido o taxonomía.
	 * @return array
	 */
	public static function meta( string $kind, string $context ): array {
		$product = 'product' === $context;
		$groups  = array();

		$groups[ __( 'Search engines', 'espx-seo' ) ] = array(
			'title'     => array( 'counted', __( 'SEO title', 'espx-seo' ), __( 'Empty: the template is used. Keyword at the beginning, 50-60 characters.', 'espx-seo' ), '', array( 'max' => 60 ), 'V1 p.75' ),
			'desc'      => array( 'countedarea', __( 'Meta description', 'espx-seo' ), __( 'Empty: the template is used. 120-160 characters, with a benefit and a call to action.', 'espx-seo' ), '', array( 'max' => 160 ), 'V1 p.75' ),
			'kw'        => array( 'text', __( 'Main keyword', 'espx-seo' ), __( 'One per URL. If you repeat it on another page we will warn you about cannibalization.', 'espx-seo' ), '', null, 'V1 p.38' ),
			'intent'    => array( 'select', __( 'Search intent', 'espx-seo' ), '', '', self::intents(), 'V2 p.37' ),
			'phase'     => array( 'select', __( 'Customer stage', 'espx-seo' ), '', '', self::phases(), 'V2 p.57' ),
			'robots'    => array(
				'select',
				__( 'Indexing', 'espx-seo' ),
				'',
				'',
				array(
					''        => __( 'According to the general rules', 'espx-seo' ),
					'index'   => __( 'Always index', 'espx-seo' ),
					'noindex' => __( 'Do not index', 'espx-seo' ),
				),
				'V1 p.62',
			),
			'canonical' => array( 'url', __( 'Canonical URL', 'espx-seo' ), __( 'Only if this content is a duplicate of another URL.', 'espx-seo' ), '', null, 'V2 p.92' ),
			'og_image'  => array( 'url', __( 'Sharing image', 'espx-seo' ), __( 'Empty: the featured image is used.', 'espx-seo' ), '' ),
		);
		if ( 'post' === $kind && ( $product || 'post' === $context ) ) {
			$groups[ array_key_first( $groups ) ]['main_cat'] = array( 'term', __( 'Main category', 'espx-seo' ), __( 'For breadcrumbs, titles and, if your permalinks include the category, the address. It must also be ticked in this content. Empty: chosen automatically.', 'espx-seo' ), 0, array( 'taxonomy' => $product ? 'product_cat' : 'category' ) );
		}

		if ( $product ) {
			$groups[ __( 'Quotable summary', 'espx-seo' ) ]     = array(
				'what'    => array( 'area', __( 'What it is', 'espx-seo' ), __( 'Name, category and main use in one full sentence. Example: “X is a road running shoe with an 8 mm drop”.', 'espx-seo' ), '', null, 'V2 p.96' ),
				'who'     => array( 'area', __( 'Who it is for', 'espx-seo' ), __( 'User, need and benefit.', 'espx-seo' ), '', null, 'V2 p.97' ),
				'bestfor' => array( 'text', __( 'Best for…', 'espx-seo' ), __( 'Appears in comparisons. Example: “starting to run”.', 'espx-seo' ), '', null, 'V2 p.66' ),
				'compare' => array( 'text', __( 'Compare with', 'espx-seo' ), __( 'IDs or SKUs separated by commas.', 'espx-seo' ), '', null, 'V2 p.73' ),
			);
			$groups[ __( 'Stock and life cycle', 'espx-seo' ) ] = array(
				'life'         => array(
					'select',
					__( 'Status', 'espx-seo' ),
					'',
					'',
					array(
						''             => __( 'Normal', 'espx-seo' ),
						'restock'      => __( 'Out of stock, will be restocked', 'espx-seo' ),
						'discontinued' => __( 'Discontinued: keep and offer alternatives', 'espx-seo' ),
						'gone'         => __( 'Removed with no replacement (410)', 'espx-seo' ),
					),
					'V1 p.91',
				),
				'restock_date' => array( 'date', __( 'Expected restock date', 'espx-seo' ), '', '', null, 'V1 p.92' ),
				'alternatives' => array( 'text', __( 'Alternatives', 'espx-seo' ), __( 'IDs or SKUs. Empty: chosen from the same category, in stock.', 'espx-seo' ), '', null, 'V1 p.93' ),
				'redirect_to'  => array( 'url', __( 'Redirect destination', 'espx-seo' ), __( 'Empty: the main category. Applied once the general period has passed since you mark it as discontinued.', 'espx-seo' ), '', null, 'V1 p.93' ),
			);
			$groups[ __( 'Video', 'espx-seo' ) ]                = array(
				'video_url'      => array( 'url', __( 'Video URL', 'espx-seo' ), __( 'YouTube, Vimeo or a file.', 'espx-seo' ), '', null, 'V1 p.81' ),
				'video_name'     => array( 'text', __( 'Video title', 'espx-seo' ), '', '' ),
				'video_date'     => array( 'date', __( 'Publication date', 'espx-seo' ), __( 'Google requires it.', 'espx-seo' ), '' ),
				'video_thumb'    => array( 'url', __( 'Thumbnail', 'espx-seo' ), __( 'Empty: the YouTube one or the product image.', 'espx-seo' ), '' ),
				'video_duration' => array( 'text', __( 'Length (minutes:seconds)', 'espx-seo' ), '', '' ),
			);
		}

		if ( 'term' === $kind ) {
			$modules = array(
				'intro' => array( 'area', __( 'Introduction above the listing', 'espx-seo' ), __( 'Two or three sentences that help people choose. Basic HTML allowed.', 'espx-seo' ), '', null, 'V1 p.80' ),
				'guide' => array( 'html', __( 'Guide below the listing', 'espx-seo' ), __( 'Buying criteria, glossary, decision table. No filler.', 'espx-seo' ), '', null, 'V2 p.62' ),
			);
			if ( 'product_cat' === $context ) {
				$modules += array(
					'selection' => array(
						'select',
						__( 'Selection block', 'espx-seo' ),
						'',
						'',
						array(
							''           => __( 'The general one', 'espx-seo' ),
							'none'       => __( 'None', 'espx-seo' ),
							'popularity' => __( 'Best sellers', 'espx-seo' ),
							'rating'     => __( 'Top rated', 'espx-seo' ),
							'date'       => __( 'New arrivals', 'espx-seo' ),
							'sale'       => __( 'On sale', 'espx-seo' ),
						),
						'V2 p.65',
					),
					'compare'   => array( 'text', __( 'Quick comparison', 'espx-seo' ), __( 'IDs or SKUs of 2 to 4 products.', 'espx-seo' ), '', null, 'V2 p.66' ),
					'related'   => array(
						'rows',
						__( 'Related categories', 'espx-seo' ),
						__( 'Weight: 0.9 direct relation · 0.7 complement · 0.5 affinity · 0.3 weak.', 'espx-seo' ),
						array(),
						array(
							'term'   => array( 'term', __( 'Category', 'espx-seo' ) ),
							'anchor' => array( 'text', __( 'Link text', 'espx-seo' ) ),
							'weight' => array(
								'select',
								__( 'Weight', 'espx-seo' ),
								array(
									'0.9' => '0,9',
									'0.7' => '0,7',
									'0.5' => '0,5',
									'0.3' => '0,3',
								),
							),
						),
						'V2 p.63',
					),
				);
			}
			$modules['links']                           = array(
				'rows',
				__( 'Popular searches and guides', 'espx-seo' ),
				__( 'Visible HTML links to strategic filters, subcategories or articles.', 'espx-seo' ),
				array(),
				array(
					'label' => array( 'text', __( 'Link text', 'espx-seo' ) ),
					'url'   => array( 'url', 'URL' ),
				),
				'V2 p.68',
			);
			$groups[ __( 'Page modules', 'espx-seo' ) ] = $modules;
		} else {
			$links = array(
				'sources' => array(
					'rows',
					__( 'Sources', 'espx-seo' ),
					__( 'Shown at the end of the content.', 'espx-seo' ),
					array(),
					array(
						'label' => array( 'text', __( 'Name', 'espx-seo' ) ),
						'url'   => array( 'url', 'URL' ),
					),
					'V2 p.45',
				),
			);
			if ( ! $product && Plugin::woo() ) {
				$links = array( 'products' => array( 'text', __( 'Recommended products', 'espx-seo' ), __( 'IDs or SKUs. They appear at the end of the article with price and link.', 'espx-seo' ), '', null, 'V1 p.38' ) ) + $links;
			}
			if ( ! $product ) {
				$groups[ __( 'Links and sources', 'espx-seo' ) ] = $links;
			}
		}

		$groups[ __( 'Frequently asked questions', 'espx-seo' ) ] = array(
			'faq' => array(
				'rows',
				__( 'Questions and answers', 'espx-seo' ),
				__( 'Real customer questions, with a direct answer in the first sentence. Shown on the page and in the markup.', 'espx-seo' ),
				array(),
				array(
					'q' => array( 'text', __( 'Question', 'espx-seo' ) ),
					'a' => array( 'area', __( 'Response', 'espx-seo' ) ),
				),
				'V1 p.86 · V2 p.67',
			),
		);

		$groups[ __( 'Campaigns', 'espx-seo' ) ] = array(
			'is_campaign' => array( 'check', __( 'This is a recurring campaign page', 'espx-seo' ), __( 'Keep the same URL every year. It will be linked in [espx_campaigns].', 'espx-seo' ), 0, null, 'V1 p.95' ),
			'campaign'    => array(
				'rows',
				__( 'Title and description by date', 'espx-seo' ),
				__( 'Repeats every year. Outside those dates the normal text returns. You can use %year%.', 'espx-seo' ),
				array(),
				array(
					'from'  => array( 'text', __( 'From (DD-MM)', 'espx-seo' ) ),
					'to'    => array( 'text', __( 'To (DD-MM)', 'espx-seo' ) ),
					'title' => array( 'text', __( 'Title', 'espx-seo' ) ),
					'desc'  => array( 'area', __( 'Description', 'espx-seo' ) ),
				),
				'V1 p.97',
			),
		);

		if ( '' === Languages::plugin() ) {
			$groups[ __( 'Languages', 'espx-seo' ) ] = array(
				'hreflang' => array(
					'rows',
					__( 'Versions in other languages', 'espx-seo' ),
					__( 'Include the URL of each version; this page’s own is added automatically. The others must link back.', 'espx-seo' ),
					array(),
					array(
						'lang' => array( 'text', __( 'Code (fr, fr-BE, x-default)', 'espx-seo' ) ),
						'url'  => array( 'url', 'URL' ),
					),
					'V1 p.44',
				),
			);
		}
		return (array) apply_filters( 'espx_seo_meta_fields', $groups, $kind, $context );
	}

	/**
	 * Campos de autoría del perfil.
	 *
	 * @return array
	 */
	public static function user(): array {
		return array(
			'job'      => array( 'text', __( 'Position', 'espx-seo' ), __( 'Example: Foreign trade consultant', 'espx-seo' ), '' ),
			'expert'   => array( 'text', __( 'Areas of expertise', 'espx-seo' ), __( 'Separated by commas.', 'espx-seo' ), '' ),
			'proof'    => array( 'area', __( 'Experience and credentials', 'espx-seo' ), __( 'Years, certifications, projects. Verifiable facts.', 'espx-seo' ), '' ),
			'profiles' => array( 'area', __( 'Professional profiles', 'espx-seo' ), __( 'One URL per line.', 'espx-seo' ), '' ),
		);
	}

	/**
	 * Intenciones de búsqueda.
	 *
	 * @return array
	 */
	public static function intents(): array {
		return array(
			''        => '—',
			'know'    => __( 'Know (informational)', 'espx-seo' ),
			'compare' => __( 'Commercial research', 'espx-seo' ),
			'do'      => __( 'Buy or do', 'espx-seo' ),
			'visit'   => __( 'Visit in person', 'espx-seo' ),
			'go'      => __( 'Go to a website', 'espx-seo' ),
		);
	}

	/**
	 * Fases del cliente.
	 *
	 * @return array
	 */
	public static function phases(): array {
		return array(
			''     => '—',
			'tofu' => __( 'Awareness (TOFU)', 'espx-seo' ),
			'mofu' => __( 'Consideration (MOFU)', 'espx-seo' ),
			'bofu' => __( 'Decision (BOFU)', 'espx-seo' ),
			'post' => __( 'Loyalty', 'espx-seo' ),
		);
	}

	/**
	 * Como sanitize_text_field(), pero sin comerse variables que parecen octetos (%be… en %benefit%, %ca… en %category%).
	 *
	 * @param string $value Valor.
	 * @return string
	 */
	public static function text( string $value ): string {
		return trim( preg_replace( '/[\r\n\t ]+/', ' ', wp_strip_all_tags( wp_check_invalid_utf8( $value ) ) ) );
	}

	/**
	 * URL completa de una página de este sitio. Admite rutas («/contacto/», «contacto») y direcciones sin https.
	 *
	 * @param string $value Texto escrito en el formulario.
	 * @return string Cadena vacía si la dirección es de otro sitio.
	 */
	private static function own_url( string $value ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! preg_match( '#^https?://#i', $value ) ) {
			$first = strtolower( (string) strtok( ltrim( $value, '/' ), '/:?' ) );
			$bare  = preg_replace( '/^www\./', '', $first );
			$value = preg_replace( '/^www\./', '', $host ) === $bare
				? wp_parse_url( home_url(), PHP_URL_SCHEME ) . '://' . ltrim( $value, '/' )
				: Languages::home( $value );
		}
		$url = esc_url_raw( $value, array( 'http', 'https' ) );
		return '' === Support::path( $url ) ? '' : $url;
	}

	/**
	 * Sanitiza un valor según el tipo de campo.
	 *
	 * @param array $f     Definición del campo.
	 * @param mixed $value Valor.
	 * @return mixed
	 */
	public static function sanitize( array $f, mixed $value ): mixed {
		$f = isset( $f['type'] ) ? $f : self::field( $f );
		switch ( $f['type'] ) {
			case 'check':
				return empty( $value ) ? 0 : 1;
			case 'number':
				return is_numeric( $value ) ? (int) $value : (int) $f['default'];
			case 'url':
				$value = trim( (string) $value );
				return '' !== $value && '/' === $value[0] && '//' !== substr( $value, 0, 2 ) ? esc_url_raw( home_url( $value ) ) : esc_url_raw( $value, array( 'http', 'https' ) );
			case 'own_page':
				return self::own_url( (string) $value );
			case 'date':
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $value ) ? (string) $value : '';
			case 'area':
			case 'html':
				return trim( wp_kses_post( (string) $value ) );
			case 'countedarea':
				return self::text( (string) $value );
			case 'select':
				return array_key_exists( (string) $value, $f['options'] ) ? (string) $value : (string) $f['default'];
			case 'term':
				return absint( $value );
			case 'pages':
				return array_values( array_filter( array_map( 'absint', (array) $value ) ) );
			case 'types':
				return array_values( array_filter( array_map( 'sanitize_key', (array) $value ) ) );
			case 'rows':
				$rows = array();
				foreach ( (array) $value as $row ) {
					if ( ! is_array( $row ) ) {
						continue;
					}
					$clean = array();
					$full  = false;
					foreach ( $f['cols'] as $key => $col ) {
						// En los repetidores, la tercera posición de un select son sus opciones.
						$def           = array(
							'type'    => $col[0],
							'default' => 'select' === $col[0] ? (string) array_key_first( $col[2] ) : '',
							'options' => 'select' === $col[0] ? $col[2] : array(),
							'cols'    => array(),
						);
						$clean[ $key ] = self::sanitize( $def, $row[ $key ] ?? '' );
						$full          = $full || ( 'select' !== $col[0] && ! empty( $clean[ $key ] ) );
					}
					if ( $full ) {
						$rows[] = $clean;
					}
				}
				return $rows;
			default:
				return self::text( (string) $value );
		}
	}
}
