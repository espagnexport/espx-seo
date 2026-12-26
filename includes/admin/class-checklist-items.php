<?php
/**
 * Acciones de los dos ebooks que necesitan a una persona. Cada ficha se entiende sin abrir el libro.
 *
 * @package EspxSeo
 */

namespace Espx\SEO\Admin;

use Espx\SEO\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Acciones de los dos ebooks que necesitan a una persona. Cada ficha se entiende sin abrir el libro.
 *
 * Datos opcionales de cada acción:
 * check: método de Checklist_Checks que contrasta la acción con la web.
 * auto:  la acción se completa sola cuando la comprobación da «Cumple».
 * every: días tras los que conviene repasarla.
 */
final class Checklist_Items {

	/**
	 * Acciones ya construidas.
	 *
	 * @var array|null
	 */
	private static ?array $items = null;

	/**
	 * Olvida las acciones preparadas para volver a construirlas en otro idioma.
	 */
	public static function flush(): void {
		self::$items = null;
	}

	/**
	 * Pantalla donde se edita el menú. Los temas de bloques no tienen Apariencia > Menús:
	 * abrirla da un error, y el menú se cambia en el editor del sitio.
	 *
	 * @return string Vacío si el tema no ofrece ninguna de las dos.
	 */
	private static function menu_link(): string {
		if ( wp_is_block_theme() ) {
			return 'site-editor.php?path=/navigation';
		}
		return current_theme_supports( 'menus' ) || current_theme_supports( 'widgets' ) ? 'nav-menus.php' : '';
	}

	/**
	 * Fases de la hoja de ruta.
	 *
	 * @return array
	 */
	public static function phases(): array {
		return array(
			1 => __( 'Phase 1 · Technical groundwork (days 1-20)', 'espx-seo' ),
			2 => __( 'Phase 2 · Demand and catalog (days 20-45)', 'espx-seo' ),
			3 => __( 'Phase 3 · Citable assets (days 45-70)', 'espx-seo' ),
			4 => __( 'Phase 4 · Distribution and measurement (days 70-90)', 'espx-seo' ),
		);
	}

	/**
	 * Áreas en las que se agrupan las acciones.
	 *
	 * @return array
	 */
	public static function areas(): array {
		return array(
			'demand'  => __( 'Customer, market and keywords', 'espx-seo' ),
			'arch'    => __( 'Architecture and internal linking', 'espx-seo' ),
			'tech'    => __( 'Crawling, indexing and URLs', 'espx-seo' ),
			'perf'    => __( 'Performance', 'espx-seo' ),
			'home'    => __( 'Home page and listings', 'espx-seo' ),
			'product' => __( 'Product pages and catalog', 'espx-seo' ),
			'content' => __( 'Content and blog', 'espx-seo' ),
			'ai'      => __( 'Use of AI and shopping agents', 'espx-seo' ),
			'trust'   => __( 'Company and trust', 'espx-seo' ),
			'offsite' => __( 'Brand and authority beyond the website', 'espx-seo' ),
			'measure' => __( 'Measurement and follow-up', 'espx-seo' ),
		);
	}

	/**
	 * Añade una acción a la lista.
	 *
	 * @param string $id    Identificador.
	 * @param int    $phase Fase de la hoja de ruta.
	 * @param string $area  Área.
	 * @param string $title Título.
	 * @param string $why   Motivo.
	 * @param array  $steps Pasos.
	 * @param string $ref   Volumen y página del ebook.
	 * @param array  $more  Datos opcionales de la acción.
	 */
	private static function add( string $id, int $phase, string $area, string $title, string $why, array $steps, string $ref, array $more = array() ): void {
		self::$items[ $id ] = $more + compact( 'phase', 'area', 'title', 'why', 'steps', 'ref' ) + array(
			'check' => '',
			'auto'  => false,
			'every' => 0,
			'link'  => '',
			'woo'   => false,
		);
	}

	/**
	 * Todas las acciones que corresponden a este sitio.
	 *
	 * @return array
	 */
	public static function all(): array {
		if ( null !== self::$items ) {
			return self::$items;
		}
		self::$items = array();
		$set         = 'admin.php?page=espx-seo-settings&tab=';
		$audit       = 'admin.php?page=espx-seo-audit';
		$bulk        = 'admin.php?page=espx-seo-bulk';

		/* ---------- Cliente, mercado y palabras clave ---------- */
		self::add(
			'persona',
			2,
			'demand',
			__( 'Define your ideal customer', 'espx-seo' ),
			__( 'If you don’t know who you are talking to, it is easy to attract visitors who don’t buy.', 'espx-seo' ),
			array(
				__( 'Describe one single person using real customer data or, if the store is new, research.', 'espx-seo' ),
				__( 'Write down their problem, what they want to achieve, what they see and hear, what holds them back, their limits and how much they know about the product.', 'espx-seo' ),
				__( 'Write the five questions they would ask before buying from you. They will be your first FAQs.', 'espx-seo' ),
			),
			'V1 p.14 · V2 p.21',
			array( 'every' => 365 )
		);
		self::add(
			'journey',
			2,
			'demand',
			__( 'Map the customer journey and its touchpoints', 'espx-seo' ),
			__( 'Decisions don’t follow a straight line: people explore, compare, go back and return. It helps to know what matters at each moment.', 'espx-seo' ),
			array(
				__( 'List every touchpoint: search, social media, video, reviews, product page, payment, delivery and after-sales.', 'espx-seo' ),
				__( 'Next to each one, note the emotion, the doubt and the channel that carries the most weight.', 'espx-seo' ),
				__( 'Mark the friction points (long checkout, unclear shipping, poor product page) and assign an improvement to each one.', 'espx-seo' ),
			),
			'V1 p.18 · V2 p.23',
			array( 'every' => 365 )
		);
		self::add(
			'market',
			2,
			'demand',
			__( 'Analyze trends, opportunities and challenges in your sector', 'espx-seo' ),
			__( 'Needs that nobody meets are the cheapest way in.', 'espx-seo' ),
			array(
				__( 'Check forums, social media, other stores’ reviews and your own site searches.', 'espx-seo' ),
				__( 'Write down three trends that affect your customer, three poorly met needs and three risks.', 'espx-seo' ),
				__( 'Turn each need into an idea for a guide, a category or a product.', 'espx-seo' ),
			),
			'V1 p.20',
			array( 'every' => 180 )
		);
		self::add(
			'competitors',
			2,
			'demand',
			__( 'Compare your website with three competitors', 'espx-seo' ),
			__( 'The point is not to copy them but to see what they leave undone.', 'espx-seo' ),
			array(
				__( 'Choose three that appear on Google for your searches, not just the ones you know.', 'espx-seo' ),
				__( 'Compare categories, product pages, blog, reviews, navigation and trust in a table of strengths and weaknesses.', 'espx-seo' ),
				__( 'List the keywords they rank for and you don’t.', 'espx-seo' ),
			),
			'V1 p.21 y 29',
			array( 'every' => 180 )
		);
		self::add(
			'research',
			2,
			'demand',
			__( 'Carry out the keyword research', 'espx-seo' ),
			__( 'AI tools don’t know real search volumes: you need a data source.', 'espx-seo' ),
			array(
				__( 'Gather terms from Search Console, your site search, the catalog, competitors and an SEO tool.', 'espx-seo' ),
				__( 'Record in a spreadsheet: term, volume, difficulty, intent, stage of the journey, modules shown by Google and type of page that answers it.', 'espx-seo' ),
				__( 'Separate broad terms from specific ones (long tail): the latter have fewer searches but stronger intent.', 'espx-seo' ),
			),
			'V1 p.29 · V2 p.51',
			array( 'every' => 180 )
		);
		self::add(
			'objections',
			2,
			'demand',
			__( 'Separate buying signals from objections', 'espx-seo' ),
			__( 'Someone searching for “reviews” or “returns” is about to decide and something is holding them back.', 'espx-seo' ),
			array(
				__( 'Purchase: best, comparison, price, offer, “for” + use.', 'espx-seo' ),
				__( 'Objection: expensive, warranty, slow, doesn’t work, is it reliable, alternatives.', 'espx-seo' ),
				__( 'Cross-check with returns, abandoned carts and customer service queries.', 'espx-seo' ),
				__( 'Answer each objection on the product or category page, before the user leaves to look for the answer.', 'espx-seo' ),
			),
			'V2 p.59'
		);
		self::add(
			'serp',
			2,
			'demand',
			__( 'Look at what Google shows for your main searches', 'espx-seo' ),
			__( 'The results page tells you which format the user expects: store, guide, video, map or direct answer.', 'espx-seo' ),
			array(
				__( 'Search for your ten main terms in a private window.', 'espx-seo' ),
				__( 'Note whether products, videos, questions, a map, social media or an AI answer appear.', 'espx-seo' ),
				__( 'Adapt the type of page: if only categories appear, don’t try to rank an article.', 'espx-seo' ),
			),
			'V2 p.25 y 37',
			array( 'every' => 180 )
		);
		self::add(
			'keywords',
			2,
			'demand',
			__( 'Assign a keyword, an intent and a stage to each URL', 'espx-seo' ),
			__( 'Each page should answer a single intent and each intent should have a single page.', 'espx-seo' ),
			array(
				__( 'Categories for broad searches; filters for mid-level ones; product pages for very specific ones.', 'espx-seo' ),
				__( 'Fill in the keyword in the bulk editor, starting with the categories.', 'espx-seo' ),
				__( 'If two pages share a term, merge them with a 301 or give them different angles.', 'espx-seo' ),
			),
			'V1 p.38 · V2 p.36',
			array(
				'check' => 'keywords',
				'link'  => $bulk,
			)
		);
		self::add(
			'priority',
			2,
			'demand',
			__( 'Prioritize by business value, not just by volume', 'espx-seo' ),
			__( 'A term with few searches and a good margin can be worth more than a very popular one.', 'espx-seo' ),
			array(
				__( 'Score from 1 to 5: business potential, closeness to purchase, real opportunity, value you can add and effort.', 'espx-seo' ),
				__( 'Add up the first four, subtract the effort and sort.', 'espx-seo' ),
				__( 'Work on the top ten and score them again with Search Console data.', 'espx-seo' ),
			),
			'V2 p.38',
			array( 'every' => 90 )
		);

		/* ---------- Arquitectura ---------- */
		self::add(
			'map',
			2,
			'arch',
			__( 'Move from a list of words to a topic map', 'espx-seo' ),
			__( 'Search engines and assistants place more trust in whoever covers a topic in full.', 'espx-seo' ),
			array(
				__( 'Choose a central topic and its main page (a category or a broad guide).', 'espx-seo' ),
				__( 'Add the subtopics that answer specific doubts and the content that helps people decide: comparisons, guides, questions.', 'espx-seo' ),
				__( 'Link each subtopic to the main page and to its siblings.', 'espx-seo' ),
			),
			'V2 p.32 y 41'
		);
		self::add(
			'menu',
			1,
			'arch',
			__( 'Review the menu and the category names', 'espx-seo' ),
			__( 'The menu should use the customer’s words, not company jargon.', 'espx-seo' ),
			array(
				__( 'Compare each menu item with your keyword research.', 'espx-seo' ),
				__( 'Keep the main categories visible and group the rest logically.', 'espx-seo' ),
				__( 'Ask someone from outside to find three products without help.', 'espx-seo' ),
			),
			'V1 p.35 y 76',
			array(
				'check' => 'menu',
				'link'  => self::menu_link(),
			)
		);
		self::add(
			'depth',
			1,
			'arch',
			__( 'Check that what matters is only a few clicks away', 'espx-seo' ),
			__( 'Pages far from the home page are crawled less and are harder to find.', 'espx-seo' ),
			array(
				__( 'Trace the path from the home page to your main products.', 'espx-seo' ),
				__( 'If it takes more than five clicks, add links from the home page, the parent category or a guide.', 'espx-seo' ),
				__( 'Link to orphan pages or remove them.', 'espx-seo' ),
			),
			'V1 p.64 y 68',
			array(
				'check' => 'orphans',
				'auto'  => true,
				'link'  => $audit . '&issue=orphan',
			)
		);
		self::add(
			'anchors',
			1,
			'arch',
			__( 'Change generic link texts', 'espx-seo' ),
			__( '“Click here” says nothing to readers or crawlers.', 'espx-seo' ),
			array(
				__( 'Replace “see more” or “here” with the name of what is on the other side.', 'espx-seo' ),
				__( 'Don’t link to results with filters or parameters: use the category or the strategic facet.', 'espx-seo' ),
			),
			'V1 p.68 y 78',
			array(
				'check' => 'anchors',
				'auto'  => true,
				'link'  => $audit . '&issue=anchor',
			)
		);
		self::add(
			'facets',
			2,
			'arch',
			__( 'Decide which filters deserve a page of their own', 'espx-seo' ),
			__( 'Every combination of filters can create a URL. Only a few are in demand.', 'espx-seo' ),
			array(
				__( 'Index a combination only if people search for it, it has enough stable products and you can give it its own text.', 'espx-seo' ),
				__( 'Example: “red shoes” may make sense; “size 43 shoes” does not.', 'espx-seo' ),
				__( 'Declare it in Settings → Indexing with a title, description and text. The rest stays out of the index.', 'espx-seo' ),
			),
			'V1 p.57 · V2 p.90',
			array(
				'check' => 'facets',
				'link'  => $set . 'indexing',
				'woo'   => true,
				'every' => 180,
			)
		);
		self::add(
			'tags',
			1,
			'arch',
			__( 'Clean up the tags', 'espx-seo' ),
			__( 'Tags created without control duplicate categories and end up with one or two items.', 'espx-seo' ),
			array(
				__( 'Delete the ones not in use and merge those that mean the same thing.', 'espx-seo' ),
				__( 'If one matches a category or a filter, redirect it there.', 'espx-seo' ),
				__( 'Add text to and index only those that answer a real search.', 'espx-seo' ),
			),
			'V1 p.41',
			array(
				'check' => 'tags',
				'auto'  => true,
				'link'  => 'edit-tags.php?taxonomy=post_tag',
			)
		);

		/* ---------- Rastreo, indexación y URL ---------- */
		self::add(
			'audit',
			1,
			'tech',
			__( 'Analyze all content', 'espx-seo' ),
			__( 'This is the starting point: without it, several checks in this list have no data.', 'espx-seo' ),
			array( __( 'Open Audit and press “Analyze all content”.', 'espx-seo' ), __( 'Repeat it every month and after major changes.', 'espx-seo' ) ),
			'V2 p.114',
			array(
				'check' => 'audit',
				'auto'  => true,
				'link'  => $audit,
			)
		);
		self::add(
			'console',
			1,
			'tech',
			__( 'Register with Search Console and Bing Webmaster Tools', 'espx-seo' ),
			__( 'They are the only way to know what search engines really see.', 'espx-seo' ),
			array(
				__( 'Verify the domain in both tools.', 'espx-seo' ),
				__( 'Submit the sitemap: /wp-sitemap.xml', 'espx-seo' ),
				__( 'Turn on the email alerts.', 'espx-seo' ),
			),
			'V1 p.65 · V2 p.85',
			array(
				'check' => 'console',
				'link'  => $set . 'metas',
			)
		);
		self::add(
			'indexed',
			1,
			'tech',
			__( 'Review what is indexed and what is not', 'espx-seo' ),
			__( 'Some pages enter the index by accident and other important ones are left out.', 'espx-seo' ),
			array(
				__( 'In Search Console open Indexing → Pages and read the reasons for exclusion.', 'espx-seo' ),
				__( 'Don’t worry about the ones you exclude on purpose (noindex, redirects); watch for changes in the trend.', 'espx-seo' ),
				__( 'Look at the list of indexed pages too: if filters, searches or test pages appear, fix it.', 'espx-seo' ),
			),
			'V1 p.65 · V2 p.84',
			array( 'every' => 30 )
		);
		self::add(
			'robots',
			1,
			'tech',
			__( 'Check what you block and why', 'espx-seo' ),
			__( 'A copied robots.txt or a forgotten “test” noindex can wipe the site from Google.', 'espx-seo' ),
			array(
				__( 'Open /robots.txt and make sure you understand every line.', 'espx-seo' ),
				__( 'Don’t block a URL you want to deindex: the search engine has to get in to read the noindex.', 'espx-seo' ),
				__( 'Decide whether to allow AI training bots; it is best to let AI search bots in.', 'espx-seo' ),
			),
			'V1 p.67 · V2 p.92',
			array(
				'check' => 'robots',
				'link'  => $set . 'crawl',
				'every' => 90,
			)
		);
		self::add(
			'ai_access',
			1,
			'tech',
			__( 'Check that assistants can open your website', 'espx-seo' ),
			__( 'A firewall or a CDN can block them without you noticing. If they can’t read the page, they can’t cite it.', 'espx-seo' ),
			array(
				__( 'Open Audit and press “Test access”.', 'espx-seo' ),
				__( 'If a bot is blocked, allow it by name in your firewall, CDN or security plugin.', 'espx-seo' ),
				__( 'Come back after a few weeks and check that real visits are recorded.', 'espx-seo' ),
			),
			'',
			array(
				'check' => 'ai_access',
				'auto'  => true,
				'link'  => $audit,
			)
		);
		self::add(
			'google_ai',
			1,
			'tech',
			__( 'Confirm that Google can use your website in its AI answers', 'espx-seo' ),
			__( 'Google requires the website to be included in this Search Console setting to appear in AI Overviews and AI Mode.', 'espx-seo' ),
			array(
				__( 'In Search Console, open Settings → Search generative AI.', 'espx-seo' ),
				__( 'Check that the property is included or inherits that option from a property that is.', 'espx-seo' ),
			),
			'',
			array( 'every' => 180 )
		);
		self::add(
			'indexnow',
			1,
			'tech',
			__( 'Notify search engines when a page changes', 'espx-seo' ),
			__( 'With IndexNow, Bing learns of changes without waiting for its next visit. This helps its AI answers use the current version.', 'espx-seo' ),
			array(
				__( 'Turn it on in Settings → Crawling and bots.', 'espx-seo' ),
				__( 'Modify a page and, a few minutes later, check in that same screen that the notice was accepted.', 'espx-seo' ),
			),
			'',
			array(
				'check' => 'indexnow',
				'auto'  => true,
				'link'  => $set . 'crawl',
			)
		);
		self::add(
			'legal',
			1,
			'tech',
			__( 'Choose the legal pages that should not appear on Google', 'espx-seo' ),
			__( 'Privacy, cookies or terms don’t bring anyone in from search.', 'espx-seo' ),
			array( __( 'Select them in Settings → Indexing. Customers will still be able to open them.', 'espx-seo' ) ),
			'V1 p.72',
			array(
				'check' => 'legal',
				'auto'  => true,
				'link'  => $set . 'indexing',
			)
		);
		self::add(
			'domain',
			1,
			'tech',
			__( 'Unify the domain: https, www and trailing slash', 'espx-seo' ),
			__( 'If the site responds at several addresses, the whole site is duplicated.', 'espx-seo' ),
			array(
				__( 'Type the http://, www and non-www versions in the browser: they should all end up at the same one.', 'espx-seo' ),
				__( 'The redirect must be a 301 in a single hop. It is set up in the hosting, the CDN or .htaccess.', 'espx-seo' ),
			),
			'V1 p.44 y 71',
			array(
				'check' => 'domain',
				'auto'  => true,
			)
		);
		self::add(
			'slugs',
			1,
			'tech',
			__( 'Define the URL structure and don’t change it without a plan', 'espx-seo' ),
			__( 'For Google, every URL change is a house move.', 'espx-seo' ),
			array(
				__( 'Short, readable, with hyphens and the keyword: /planners/a5-school-planner/', 'espx-seo' ),
				__( 'If the site already has traffic, make an inventory and prepare the redirects before changing anything.', 'espx-seo' ),
				__( 'Don’t change URLs just because they are long if they already rank.', 'espx-seo' ),
			),
			'V1 p.35 y 57',
			array(
				'check' => 'slugs',
				'link'  => $audit . '&issue=slug_chars',
			)
		);
		self::add(
			'notfound',
			1,
			'tech',
			__( 'Decide where 404 errors should go', 'espx-seo' ),
			__( 'Sending everything to the home page confuses users and Google treats it as an error.', 'espx-seo' ),
			array(
				__( 'If there is something very similar: 301 to it.', 'espx-seo' ),
				__( 'If there is no replacement and no external links: 410.', 'espx-seo' ),
				__( 'Also fix the internal link pointing to the broken URL.', 'espx-seo' ),
			),
			'V1 p.69',
			array(
				'check' => 'notfound',
				'auto'  => true,
				'link'  => 'admin.php?page=espx-seo-redirects',
				'every' => 30,
			)
		);
		self::add(
			'render',
			1,
			'tech',
			__( 'Confirm that the content doesn’t depend on JavaScript', 'espx-seo' ),
			__( 'If the price or description only appears after running scripts, a search engine or assistant may not see it.', 'espx-seo' ),
			array(
				__( 'Open a product page and look at the source code (Ctrl+U): find the name, the price and the description.', 'espx-seo' ),
				__( 'Use “Inspect URL” in Search Console to see the page as Google does.', 'espx-seo' ),
				__( 'If something is missing, ask your developers to serve it in the initial HTML.', 'espx-seo' ),
			),
			'V1 p.65 · V2 p.93',
			array(
				'check' => 'render',
				'auto'  => true,
			)
		);
		self::add(
			'markup',
			1,
			'tech',
			__( 'Validate the structured data of each template', 'espx-seo' ),
			__( 'Markup that contradicts what people see harms trust more than having none.', 'espx-seo' ),
			array(
				__( 'Run a home page, a category, a product page and an article through Google’s Rich Results Test.', 'espx-seo' ),
				__( 'Check that price, stock and ratings match what is visible.', 'espx-seo' ),
				__( 'Repeat the test when you change theme or install a plugin that adds markup.', 'espx-seo' ),
			),
			'V1 p.77 · V2 p.95',
			array(
				'check' => 'markup',
				'link'  => $audit,
				'every' => 90,
			)
		);
		self::add(
			'languages',
			1,
			'tech',
			__( 'Review the versions by language or country', 'espx-seo' ),
			__( 'hreflang only works if each version links to the others and to itself, and if the URLs exist.', 'espx-seo' ),
			array(
				__( 'Open three pages in each language and check that they match correctly.', 'espx-seo' ),
				__( 'Translate the title, description, FAQs and URL too.', 'espx-seo' ),
				__( 'If you only sell in one language, mark it as “Not applicable”.', 'espx-seo' ),
			),
			'V1 p.44 y 72',
			array( 'check' => 'languages' )
		);
		self::add(
			'deploy',
			1,
			'tech',
			__( 'Set up a review before and after each technical change', 'espx-seo' ),
			__( 'Errors fixed without documenting them come back with the next update.', 'espx-seo' ),
			array(
				__( 'Test on a copy of the site first.', 'espx-seo' ),
				__( 'Before and after, check: unique titles, canonical, robots, hreflang and structured data.', 'espx-seo' ),
				__( 'Write down the date and reason for the change where the whole team can see it.', 'espx-seo' ),
			),
			'V1 p.73'
		);
		self::add(
			'prune',
			2,
			'tech',
			__( 'Remove pages that add nothing', 'espx-seo' ),
			__( 'A website is not a museum: pages with no visits or purpose dilute the rest.', 'espx-seo' ),
			array(
				__( 'Cross-check Search Console and analytics: look for URLs with no clicks or sales in 12 months.', 'espx-seo' ),
				__( 'Decide: improve, merge with another (301), take out of the index or delete.', 'espx-seo' ),
				__( 'Before deleting, check whether it has external links or is seasonal.', 'espx-seo' ),
			),
			'V1 p.72',
			array( 'every' => 180 )
		);

		/* ---------- Rendimiento ---------- */
		self::add(
			'hosting',
			1,
			'perf',
			__( 'Assess whether your hosting is up to the job', 'espx-seo' ),
			__( 'No optimization makes a site faster than its server.', 'espx-seo' ),
			array(
				__( 'Ask your provider for: up-to-date PHP, HTTP/2 or HTTP/3, SSD drives and server caching.', 'espx-seo' ),
				__( 'Ask what happens during campaign peaks and whether they offer a CDN.', 'espx-seo' ),
				__( 'If you sell in several countries, measure loading time from each one.', 'espx-seo' ),
			),
			'V1 p.49 · V2 p.101',
			array( 'check' => 'hosting' )
		);
		self::add(
			'vitals',
			1,
			'perf',
			__( 'Measure speed and set targets', 'espx-seo' ),
			__( 'What people perceive is what counts: loading up to 2.5 s, response up to 200 ms and layout shifts up to 0.1.', 'espx-seo' ),
			array(
				__( 'Measure the home page, a category and a product page on mobile from Measurements.', 'espx-seo' ),
				__( 'Fix what is in red and measure again. Don’t chase a score of 100.', 'espx-seo' ),
			),
			'V1 p.55 · V2 p.99',
			array(
				'check' => 'vitals',
				'auto'  => true,
				'link'  => 'admin.php?page=espx-seo-stats',
			)
		);
		self::add(
			'images',
			1,
			'perf',
			__( 'Slim down images before uploading them', 'espx-seo' ),
			__( 'They are usually the heaviest part of a store.', 'espx-seo' ),
			array(
				__( 'Reduce them to the size at which they will be displayed and compress them.', 'espx-seo' ),
				__( 'Use WebP or AVIF; you can turn on WebP in Settings → Content and URLs.', 'espx-seo' ),
				__( 'Replace those on the home page and the most visited pages first.', 'espx-seo' ),
			),
			'V1 p.50 · V2 p.100',
			array(
				'check' => 'images',
				'auto'  => true,
				'link'  => 'upload.php',
			)
		);
		self::add(
			'scripts',
			1,
			'perf',
			__( 'Take stock of third-party scripts', 'espx-seo' ),
			__( 'Every pixel, chat, map or external font adds waiting time and depends on another server.', 'espx-seo' ),
			array(
				__( 'List them all and note who uses them and why. Remove those nobody defends.', 'espx-seo' ),
				__( 'Load the rest only where needed: the map on the contact page, the pixel at checkout.', 'espx-seo' ),
				__( 'Host the fonts on your own server.', 'espx-seo' ),
			),
			'V1 p.52',
			array(
				'check' => 'scripts',
				'link'  => $set . 'performance',
				'every' => 180,
			)
		);
		self::add(
			'plugins',
			1,
			'perf',
			__( 'Review the theme and the plugins', 'espx-seo' ),
			__( 'How many there are matters less than what each one does.', 'espx-seo' ),
			array(
				__( 'Delete inactive ones and those with overlapping features.', 'espx-seo' ),
				__( 'Use Query Monitor on a copy to find the ones that run the most queries.', 'espx-seo' ),
				__( 'If the theme comes with dozens of features you don’t use, consider a lighter one.', 'espx-seo' ),
			),
			'V1 p.51',
			array(
				'check' => 'plugins',
				'auto'  => true,
				'link'  => 'plugins.php',
				'every' => 180,
			)
		);
		self::add(
			'mobile',
			1,
			'perf',
			__( 'Test a purchase on an ordinary phone', 'espx-seo' ),
			__( 'Your fiber connection and computer are not your customer’s.', 'espx-seo' ),
			array(
				__( 'On mobile data and a modest phone, find a product, filter, choose a variation and get to checkout.', 'espx-seo' ),
				__( 'Note the waits, buttons that move and filters that don’t respond.', 'espx-seo' ),
			),
			'V1 p.71 · V2 p.99',
			array(
				'check' => 'mobile',
				'every' => 90,
			)
		);

		/* ---------- Portada y listados ---------- */
		self::add(
			'home',
			1,
			'home',
			__( 'Write the home page title and description', 'espx-seo' ),
			__( 'It is the most visible URL and the first impression in search results.', 'espx-seo' ),
			array( __( 'Title: main keyword and brand, up to 60 characters.', 'espx-seo' ), __( 'Description: what you sell, to whom and why you, up to 160 characters.', 'espx-seo' ) ),
			'V1 p.75',
			array(
				'check' => 'home_meta',
				'auto'  => true,
				'link'  => $set . 'metas',
			)
		);
		self::add(
			'home_text',
			1,
			'home',
			__( 'Explain on the home page what you sell', 'espx-seo' ),
			__( 'Without a clear sentence, neither users nor Google know what the store is about.', 'espx-seo' ),
			array(
				__( 'A single H1 with the main keyword.', 'espx-seo' ),
				__( 'A short introduction with what you offer and what makes you different.', 'espx-seo' ),
				__( 'Benefits in plain sight: shipping, warranty, support.', 'espx-seo' ),
			),
			'V1 p.75',
			array( 'check' => 'home_text' )
		);
		self::add(
			'home_links',
			1,
			'home',
			__( 'Link from the home page to what you want to sell', 'espx-seo' ),
			__( 'The home page has the most authority: it shares it with the pages it points to.', 'espx-seo' ),
			array(
				__( 'Links to the main categories, new arrivals and offers.', 'espx-seo' ),
				__( 'One best-sellers module and another with the latest articles.', 'espx-seo' ),
				__( 'If the link is an image, its alt text must say where it leads.', 'espx-seo' ),
			),
			'V1 p.75',
			array( 'check' => 'home_links' )
		);
		self::add( 'home_banner', 1, 'home', __( 'Keep the main banner light and up to date', 'espx-seo' ), __( 'An expired promotion looks neglected and a heavy carousel slows down loading.', 'espx-seo' ), array( __( 'One idea and one button.', 'espx-seo' ), __( 'Check the campaign date and the image size.', 'espx-seo' ) ), 'V1 p.76', array( 'every' => 30 ) );
		self::add(
			'search',
			1,
			'home',
			__( 'Keep the search box visible and its results useful', 'espx-seo' ),
			__( 'People who search within the store usually want to buy.', 'espx-seo' ),
			array(
				__( 'Visible without opening menus, on mobile too.', 'espx-seo' ),
				__( 'Try ten real searches, with typos and synonyms.', 'espx-seo' ),
				__( 'Review searches with no results and add synonyms, products or content. If your search box has no autocomplete, consider one that does.', 'espx-seo' ),
			),
			'V1 p.38 y 58',
			array(
				'check' => 'search',
				'link'  => 'admin.php?page=espx-seo-stats',
				'every' => 30,
			)
		);
		self::add(
			'grid',
			2,
			'home',
			__( 'Review what each product shows in listings', 'espx-seo' ),
			__( 'Users decide in seconds whether to open a product page.', 'espx-seo' ),
			array(
				__( 'Readable name, quality image, price, availability, rating and a clear button.', 'espx-seo' ),
				__( 'It should look the same on every card, on mobile too.', 'espx-seo' ),
				__( 'Consider showing 24 products per page instead of 12 to reduce depth.', 'espx-seo' ),
			),
			'V1 p.43 y 78',
			array(
				'check' => 'grid',
				'woo'   => true,
			)
		);
		self::add(
			'pagination',
			1,
			'home',
			__( 'Check pagination or “load more”', 'espx-seo' ),
			__( 'If products only appear on scroll, the search engine will see the first ones and nothing else.', 'espx-seo' ),
			array(
				__( 'Turn off JavaScript and see if you can reach the second page.', 'espx-seo' ),
				__( 'If you use infinite scroll, there must also be links to the pages.', 'espx-seo' ),
				__( 'For very large categories, create subcategories.', 'espx-seo' ),
			),
			'V1 p.43 y 58',
			array(
				'check' => 'pagination',
				'auto'  => true,
				'woo'   => true,
			)
		);
		self::add(
			'cats',
			2,
			'home',
			__( 'Give key categories useful content', 'espx-seo' ),
			__( 'A category that only shows products looks too much like the others.', 'espx-seo' ),
			array(
				__( 'Two or three sentences at the top that help people choose.', 'espx-seo' ),
				__( 'Below: buying criteria, comparison table, FAQs and links to subcategories.', 'espx-seo' ),
				__( 'If a text doesn’t help people decide, delete it. Filler does harm.', 'espx-seo' ),
			),
			'V1 p.80 · V2 p.62',
			array(
				'check' => 'cats',
				'link'  => 'edit-tags.php?taxonomy=product_cat&post_type=product',
				'woo'   => true,
			)
		);
		self::add(
			'relations',
			2,
			'home',
			__( 'Define which categories complement each other', 'espx-seo' ),
			__( 'An expert knows what goes with what. That judgment can’t be worked out automatically.', 'espx-seo' ),
			array(
				__( 'For each category note: what is used alongside it, its alternatives and its more specific versions.', 'espx-seo' ),
				__( 'Save it in “Related categories” with its weight: 0.9 direct, 0.7 complement, 0.5 affinity, 0.3 weak.', 'espx-seo' ),
			),
			'V2 p.63',
			array(
				'check' => 'relations',
				'link'  => 'edit-tags.php?taxonomy=product_cat&post_type=product',
				'woo'   => true,
			)
		);

		/* ---------- Fichas y catálogo ---------- */
		self::add(
			'supplier',
			2,
			'product',
			__( 'Replace the supplier’s texts', 'espx-seo' ),
			__( 'If ten stores publish the same text, there is no reason to show yours.', 'espx-seo' ),
			array(
				__( 'Start with the products that leave the best margin.', 'espx-seo' ),
				__( 'Short description with the benefits; long one with features, uses, care and warranty.', 'espx-seo' ),
				__( 'Add what only you know: common doubts, true sizing, what it goes well with.', 'espx-seo' ),
				__( 'To find out whether it is copied, search for a sentence in quotes on Google.', 'espx-seo' ),
			),
			'V1 p.46 y 80 · V2 p.114',
			array(
				'check' => 'supplier',
				'link'  => $audit . '&issue=body_dup',
				'woo'   => true,
			)
		);
		self::add(
			'products',
			2,
			'product',
			__( 'Write “What it is” and “Who it is for” for priority products', 'espx-seo' ),
			__( 'A complete, specific sentence is what an assistant can quote.', 'espx-seo' ),
			array(
				__( 'What it is: name, category and use. “X is a road running shoe with an 8 mm drop”.', 'espx-seo' ),
				__( 'Who it is for: user, need and benefit.', 'espx-seo' ),
				__( 'Avoid “this model” or “high quality”: they mean nothing outside the page.', 'espx-seo' ),
			),
			'V2 p.96',
			array(
				'check' => 'products',
				'link'  => $audit . '&issue=p_what',
				'woo'   => true,
			)
		);
		self::add(
			'intents',
			2,
			'product',
			__( 'Adapt the product page to people researching, comparing or buying', 'espx-seo' ),
			__( 'Not everyone arrives with the same need.', 'espx-seo' ),
			array(
				__( 'For those researching: benefits explained and questions answered.', 'espx-seo' ),
				__( 'For those comparing: a table and specific differences.', 'espx-seo' ),
				__( 'For those buying: price, stock, shipping and button visible. Only warn about low stock if it is true.', 'espx-seo' ),
			),
			'V2 p.71',
			array( 'woo' => true )
		);
		self::add(
			'attributes',
			2,
			'product',
			__( 'Turn adjectives into data', 'espx-seo' ),
			__( 'A comparison site or shopping agent can’t filter by “light”, but it can by 280 g.', 'espx-seo' ),
			array(
				__( 'Weight, dimensions, material, color and size as attributes with units and standardized names.', 'espx-seo' ),
				__( 'Always use the same value: not “red”, “Red” and “reddish”.', 'espx-seo' ),
				__( 'Complete variations, brand and comparable specifications.', 'espx-seo' ),
			),
			'V2 p.108',
			array(
				'check' => 'attributes',
				'link'  => $audit . '&issue=p_attrs',
				'woo'   => true,
			)
		);
		self::add(
			'identifiers',
			2,
			'product',
			__( 'Get the GTIN or MPN codes', 'espx-seo' ),
			__( 'They make it possible to recognize that your product is the same one found in other sources.', 'espx-seo' ),
			array(
				__( 'Ask each supplier for the barcode (GTIN/EAN) or the manufacturer’s reference.', 'espx-seo' ),
				__( 'Don’t make them up. If the product is handmade or your own and has none, leave it empty.', 'espx-seo' ),
			),
			'V2 p.94',
			array(
				'check' => 'identifiers',
				'link'  => $audit . '&issue=p_ids',
				'woo'   => true,
			)
		);
		self::add(
			'photos',
			2,
			'product',
			__( 'Complete the photos and videos', 'espx-seo' ),
			__( 'Several views and a real use reduce doubts and returns.', 'espx-seo' ),
			array(
				__( 'Product alone, detail, scale and in use.', 'espx-seo' ),
				__( 'Handwritten alt text on the main photo: what is shown, with the product name.', 'espx-seo' ),
				__( 'A short video for products that need a demonstration. Enter its date on the product.', 'espx-seo' ),
			),
			'V1 p.81 · V2 p.73',
			array(
				'check' => 'photos',
				'link'  => $audit . '&issue=p_gallery',
				'woo'   => true,
			)
		);
		self::add(
			'compare',
			2,
			'product',
			__( 'Prepare comparisons that help people choose', 'espx-seo' ),
			__( 'Listing features is not enough: say who each option is for.', 'espx-seo' ),
			array(
				__( 'Choose products your customers hesitate between.', 'espx-seo' ),
				__( 'Write “Best for…” on each one: getting started, professional use, saving money.', 'espx-seo' ),
				__( 'Be honest about the drawbacks.', 'espx-seo' ),
			),
			'V2 p.66',
			array(
				'check' => 'compare',
				'link'  => 'edit.php?post_type=product',
				'woo'   => true,
			)
		);
		self::add(
			'cross',
			2,
			'product',
			__( 'Choose add-ons and higher-end versions', 'espx-seo' ),
			__( 'Links between product pages sell and share authority.', 'espx-seo' ),
			array( __( 'In Product data → Linked Products, add cross-sells and upsells.', 'espx-seo' ), __( 'They should be truly compatible and in stock.', 'espx-seo' ) ),
			'V1 p.82',
			array(
				'check' => 'cross',
				'link'  => 'edit.php?post_type=product',
				'woo'   => true,
			)
		);
		self::add(
			'stock',
			2,
			'product',
			__( 'Decide what happens to each out-of-stock product', 'espx-seo' ),
			__( 'Deleting a product page with visits or links throws away what it had earned.', 'espx-seo' ),
			array(
				__( 'Coming back? Keep the page, give the date and offer a back-in-stock alert.', 'espx-seo' ),
				__( 'Not coming back, but it gets visits? Mark it as discontinued with alternatives; it will redirect later.', 'espx-seo' ),
				__( 'Does it have external links? Set a very similar 301 destination.', 'espx-seo' ),
				__( 'No visits, links or replacement? Removed (410).', 'espx-seo' ),
				__( 'For seasonal products, compare with the same months of other years before deciding.', 'espx-seo' ),
			),
			'V1 p.91',
			array(
				'check' => 'stock',
				'auto'  => true,
				'link'  => 'edit.php?post_type=product&stock_status=outofstock',
				'woo'   => true,
				'every' => 30,
			)
		);
		self::add( 'ads_stock', 2, 'product', __( 'Pause ads for what can’t be bought', 'espx-seo' ), __( 'Paying for clicks to an out-of-stock product costs money and frustrates people.', 'espx-seo' ), array( __( 'Agree on an alert with whoever runs the campaigns when a product sells out.', 'espx-seo' ), __( 'If there is stock in a physical store, say so on the product page.', 'espx-seo' ) ), 'V1 p.92', array( 'woo' => true ) );
		self::add(
			'sync',
			2,
			'product',
			__( 'Compare price and stock across all channels', 'espx-seo' ),
			__( 'Contradictions between channels are worse than missing data.', 'espx-seo' ),
			array(
				__( 'Choose ten products and compare website, cart, Merchant Center and marketplaces.', 'espx-seo' ),
				__( 'If they don’t match, find out which system is in charge and how often it syncs.', 'espx-seo' ),
			),
			'V2 p.95 y 108',
			array(
				'check' => 'sync',
				'woo'   => true,
				'every' => 30,
			)
		);

		/* ---------- Contenido ---------- */
		self::add(
			'headings',
			1,
			'content',
			__( 'Put the headings in order', 'espx-seo' ),
			__( 'Headings are the page’s table of contents, not a way to make letters bigger.', 'espx-seo' ),
			array(
				__( 'A single H1, which the theme usually adds already.', 'espx-seo' ),
				__( 'H2 for each block and H3 inside them, with no jumps or empty headings.', 'espx-seo' ),
				__( 'Word them as the question they answer.', 'espx-seo' ),
			),
			'V1 p.68 · V2 p.44',
			array(
				'check' => 'headings',
				'auto'  => true,
				'link'  => $audit . '&issue=h1_body',
			)
		);
		self::add(
			'extract',
			3,
			'content',
			__( 'Rewrite key content in quotable blocks', 'espx-seo' ),
			__( 'Assistants read separate fragments. Each block must make sense on its own.', 'espx-seo' ),
			array(
				__( 'Start each section with the answer; the nuances come afterwards.', 'espx-seo' ),
				__( 'One idea per paragraph. Use lists, steps and tables when they bring order.', 'espx-seo' ),
				__( 'Name things: avoid “this” or “the above”.', 'espx-seo' ),
				__( 'Test: copy a paragraph into a blank document. Does it make sense?', 'espx-seo' ),
			),
			'V2 p.44',
			array(
				'check' => 'extract',
				'link'  => $audit . '&issue=para_long',
			)
		);
		self::add(
			'faq',
			3,
			'content',
			__( 'Publish real FAQs', 'espx-seo' ),
			__( 'They settle the doubt before the customer leaves to look for the answer.', 'espx-seo' ),
			array(
				__( 'Take them from emails, calls, reviews and site searches.', 'espx-seo' ),
				__( 'Answer in the first sentence, without jargon.', 'espx-seo' ),
				__( 'Different for each category or product; group shipping, payment and return questions by topic.', 'espx-seo' ),
			),
			'V1 p.86 · V2 p.67',
			array( 'check' => 'faq' )
		);
		self::add(
			'blog',
			3,
			'content',
			__( 'Plan a content calendar', 'espx-seo' ),
			__( 'The blog attracts people who don’t yet know which product they need.', 'espx-seo' ),
			array(
				__( 'Alternate buying guides, comparisons, usage tips and lists.', 'espx-seo' ),
				__( 'Each article answers one question and links to its category or product.', 'espx-seo' ),
				__( 'Add your own photos, a video or an infographic.', 'espx-seo' ),
			),
			'V1 p.87',
			array(
				'check' => 'blog',
				'link'  => 'edit.php',
				'every' => 90,
			)
		);
		self::add(
			'blog_links',
			3,
			'content',
			__( 'Link the articles to the store', 'espx-seo' ),
			__( 'An article with visits and no product links is a missed opportunity.', 'espx-seo' ),
			array( __( 'Add natural links within the text to categories and product pages.', 'espx-seo' ), __( 'Fill in “Recommended products” on each post.', 'espx-seo' ) ),
			'V1 p.38',
			array(
				'check' => 'blog_links',
				'link'  => 'edit.php',
				'woo'   => true,
			)
		);
		self::add(
			'legacy',
			3,
			'content',
			__( 'Update old content', 'espx-seo' ),
			__( 'Recovering a page that already worked costs less than creating a new one.', 'espx-seo' ),
			array(
				__( 'In Search Console → Performance, compare the last 3 months with the same months of the previous year.', 'espx-seo' ),
				__( 'Prioritize those that have lost the most clicks: update data, images and links.', 'espx-seo' ),
				__( 'If it is in the top five and gets few clicks, improve the title and description.', 'espx-seo' ),
				__( 'Change the date only if you have improved the content.', 'espx-seo' ),
			),
			'V1 p.83',
			array(
				'check' => 'legacy',
				'link'  => $audit . '&issue=old',
				'every' => 90,
			)
		);
		self::add(
			'evidence',
			3,
			'content',
			__( 'Add your own data, tests and use cases', 'espx-seo' ),
			__( 'What anyone can write, anyone can replace.', 'espx-seo' ),
			array(
				__( 'Ask sales and customer service what comes up every week.', 'espx-seo' ),
				__( 'Provide your own figures, test photos, results and limitations.', 'espx-seo' ),
				__( 'Cite external sources and add a date.', 'espx-seo' ),
			),
			'V2 p.47'
		);
		self::add(
			'assets',
			3,
			'content',
			__( 'Create a resource others want to link to', 'espx-seo' ),
			__( 'Your own guides, calculators and studies attract mentions for years.', 'espx-seo' ),
			array(
				__( 'Choose one: step-by-step guide, glossary, checklist, calculator, infographic or study with your data.', 'espx-seo' ),
				__( 'It should solve a real customer problem, such as getting the size right.', 'espx-seo' ),
				__( 'Publish it on your domain, not on someone else’s platform, and update it every year.', 'espx-seo' ),
			),
			'V1 p.103 · V2 p.114'
		);
		self::add(
			'campaigns',
			3,
			'content',
			__( 'Prepare campaigns in advance', 'espx-seo' ),
			__( 'Black Friday and Christmas come every year: the page should build strength from one to the next.', 'espx-seo' ),
			array(
				__( 'A single URL with no year: /black-friday/. Don’t delete or deindex it afterwards.', 'espx-seo' ),
				__( 'Schedule titles and descriptions by date in the content.', 'espx-seo' ),
				__( 'Outside the campaign, leave recommendations and announce the next edition.', 'espx-seo' ),
				__( 'Change banners and strengthen internal links a few weeks before.', 'espx-seo' ),
			),
			'V1 p.94',
			array(
				'check' => 'campaigns',
				'link'  => $audit . '&issue=slug_year',
				'every' => 90,
			)
		);

		/* ---------- IA ---------- */
		self::add(
			'review_ai',
			3,
			'ai',
			__( 'Set up human review of AI-made content', 'espx-seo' ),
			__( 'AI confidently writes things that are not true.', 'espx-seo' ),
			array(
				__( 'Appoint one person responsible for approving each text.', 'espx-seo' ),
				__( 'Check tone, technical data, prices, measurements, compatibility and warranties.', 'espx-seo' ),
				__( 'Remove generic phrases and structures repeated across product pages.', 'espx-seo' ),
			),
			'V2 p.79'
		);
		self::add(
			'ai_limits',
			3,
			'ai',
			__( 'Agree on what is not done with AI', 'espx-seo' ),
			__( 'In some texts, a mistake has legal or safety consequences.', 'espx-seo' ),
			array(
				__( 'Never: made-up reviews.', 'espx-seo' ),
				__( 'Only with a specialist: legal policies, health, finance and product safety.', 'espx-seo' ),
				__( 'In your own voice: “About us” and the brand’s values.', 'espx-seo' ),
			),
			'V2 p.75'
		);
		self::add(
			'ai_data',
			3,
			'ai',
			__( 'Give the AI reliable data before asking for texts', 'espx-seo' ),
			__( 'Without a data sheet in front of it, it fills in the gaps.', 'espx-seo' ),
			array(
				__( 'Prepare a sheet with real attributes and the customer’s own words.', 'espx-seo' ),
				__( 'In the prompt, state role, goal, data, limits and format. Add: “if a fact is missing, say so; don’t assume it”.', 'espx-seo' ),
				__( 'Ask for a different angle per product: price, professional use, beginners.', 'espx-seo' ),
			),
			'V2 p.55 y 77'
		);
		self::add(
			'agents',
			4,
			'ai',
			__( 'Prepare the catalog for shopping agents, without rushing', 'espx-seo' ),
			__( 'The protocols are still changing. Well-ordered data works for all of them.', 'espx-seo' ),
			array(
				__( 'Prioritize complete product pages, reliable price and stock, and accessible policies.', 'espx-seo' ),
				__( 'Follow the progress of ACP (OpenAI and Stripe) and UCP (Google) in the countries where you sell.', 'espx-seo' ),
				__( 'Avoid closed developments and be wary of anyone selling “SEO for agents” as a solved problem.', 'espx-seo' ),
			),
			'V2 p.104 y 109',
			array(
				'check' => 'agents',
				'woo'   => true,
				'every' => 180,
			)
		);
		self::add(
			'feed',
			4,
			'ai',
			__( 'Connect the feed to Merchant Center', 'espx-seo' ),
			__( 'It is how Google receives your full catalog.', 'espx-seo' ),
			array( __( 'Turn on the feed in Settings → Catalog and stock.', 'espx-seo' ), __( 'Add its address in Merchant Center and fix the rejected products.', 'espx-seo' ) ),
			'V2 p.115',
			array(
				'check' => 'feed',
				'link'  => $set . 'catalog',
				'woo'   => true,
				'every' => 30,
			)
		);

		/* ---------- Empresa y confianza ---------- */
		self::add(
			'entity',
			1,
			'trust',
			__( 'Complete the company details', 'espx-seo' ),
			__( 'If the website doesn’t say who you are, assistants will work it out from other sources.', 'espx-seo' ),
			array( __( 'Fill in Settings → Entity and trust: description, address, contact, logo and profiles.', 'espx-seo' ) ),
			'V2 p.17',
			array(
				'check' => 'entity',
				'auto'  => true,
				'link'  => $set . 'entity',
			)
		);
		self::add(
			'policies',
			1,
			'trust',
			__( 'Declare returns and shipping', 'espx-seo' ),
			__( 'They are two of the doubts that most often stop a purchase.', 'espx-seo' ),
			array( __( 'Fill in time limit, cost and countries. They must match your returns page and the cart.', 'espx-seo' ) ),
			'V2 p.108',
			array(
				'check' => 'policies',
				'auto'  => true,
				'link'  => $set . 'entity',
				'woo'   => true,
			)
		);
		self::add(
			'about',
			3,
			'trust',
			__( 'Strengthen “About us”', 'espx-seo' ),
			__( 'It is the page where people check who is behind the site.', 'espx-seo' ),
			array(
				__( 'Activity, history, location, team, specialization and contact, with verifiable facts.', 'espx-seo' ),
				__( 'Real photos of the team or the workshop.', 'espx-seo' ),
				__( 'Anyone should be able to verify what you claim.', 'espx-seo' ),
				__( 'If your page has another name and is not recognized, enter its URL in Settings → Key pages.', 'espx-seo' ),
			),
			'V1 p.90 · V2 p.17',
			array(
				'check' => 'about',
				'link'  => $set . 'pages',
			)
		);
		self::add(
			'author',
			3,
			'trust',
			__( 'Complete the profiles of your authors', 'espx-seo' ),
			__( 'Content signed by someone with proven experience earns more trust.', 'espx-seo' ),
			array( __( 'Biography, position, topics, credentials and profiles in Users → Profile.', 'espx-seo' ), __( 'Don’t sign as “admin”.', 'espx-seo' ) ),
			'V1 p.90 · V2 p.45',
			array(
				'check' => 'authors',
				'link'  => 'users.php',
			)
		);
		self::add(
			'footer',
			1,
			'trust',
			__( 'Make legal and contact information easy to find', 'espx-seo' ),
			__( 'Users look in the footer for how to return, how to pay and who to call.', 'espx-seo' ),
			array(
				__( 'Links to returns, shipping, privacy and contact on every page.', 'espx-seo' ),
				__( 'Phone or email visible. You can use [espx_nap].', 'espx-seo' ),
				__( 'Seals and certifications only if they are yours and still valid.', 'espx-seo' ),
			),
			'V1 p.90',
			array(
				'check' => 'footer',
				'link'  => $set . 'pages',
			)
		);
		self::add(
			'checkout',
			1,
			'trust',
			__( 'Go through checkout from start to finish', 'espx-seo' ),
			__( 'A long checkout or one with few options ruins everything before it.', 'espx-seo' ),
			array(
				__( 'Place a real order and count the fields: remove those you don’t need.', 'espx-seo' ),
				__( 'Offer several well-known methods and guest checkout.', 'espx-seo' ),
				__( 'Show the shipping cost before the last step.', 'espx-seo' ),
			),
			'V1 p.18 y 90',
			array(
				'check' => 'checkout',
				'link'  => 'admin.php?page=wc-settings&tab=checkout',
				'woo'   => true,
				'every' => 90,
			)
		);
		self::add(
			'reviews',
			4,
			'trust',
			__( 'Start asking for reviews', 'espx-seo' ),
			__( 'Number, frequency, detail and being on several platforms all count.', 'espx-seo' ),
			array(
				__( 'Send an email a few days after delivery, to all customers alike.', 'espx-seo' ),
				__( 'Ask for details: what they use it for, which size, what they would improve.', 'espx-seo' ),
				__( 'Reply to all of them, including the bad ones. Moderate spam, not criticism.', 'espx-seo' ),
				__( 'Spread them between your website and your Google profile.', 'espx-seo' ),
			),
			'V1 p.88 · V2 p.17',
			array(
				'check' => 'reviews',
				'link'  => 'edit-comments.php?comment_type=review',
				'woo'   => true,
				'every' => 90,
			)
		);
		self::add( 'press', 3, 'trust', __( 'Show awards, certificates and press coverage', 'espx-seo' ), __( 'What others say is more convincing than what you say.', 'espx-seo' ), array( __( 'Gather mentions, certifications and named testimonials.', 'espx-seo' ), __( 'Link to the original source whenever there is one.', 'espx-seo' ), __( 'If you are an official distributor, ask the manufacturer to list you on their website.', 'espx-seo' ) ), 'V1 p.90 · V2 p.18', array( 'every' => 180 ) );

		/* ---------- Fuera de la web ---------- */
		self::add(
			'nap',
			4,
			'offsite',
			__( 'Align name, address and phone everywhere', 'espx-seo' ),
			__( 'Different details in each place cast doubt on whether you are the same company.', 'espx-seo' ),
			array(
				__( 'Compare website, Google Business Profile, LinkedIn, social media, directories and review platforms.', 'espx-seo' ),
				__( 'Use the same name, the same address and the same description of what you do.', 'espx-seo' ),
			),
			'V2 p.17',
			array(
				'check' => 'nap',
				'link'  => $set . 'entity',
				'every' => 180,
			)
		);
		self::add(
			'profiles',
			4,
			'offsite',
			__( 'Optimize your social profiles', 'espx-seo' ),
			__( 'They are your first layer of links and brand.', 'espx-seo' ),
			array( __( 'Consistent description, logo and message.', 'espx-seo' ), __( 'Link to your four or five key sections too, not just the home page.', 'espx-seo' ) ),
			'V1 p.102',
			array(
				'check' => 'profiles',
				'link'  => $set . 'entity',
				'every' => 180,
			)
		);
		self::add( 'channels', 4, 'offsite', __( 'Choose the channels where your customer decides', 'espx-seo' ), __( 'People also search on YouTube, TikTok, Reddit or Amazon.', 'espx-seo' ), array( __( 'Ask your customers where they discovered you and where they looked for information.', 'espx-seo' ), __( 'Choose two channels and post there consistently; more than that spreads you thin.', 'espx-seo' ), __( 'Adapt the format: demonstrations, comparisons and answers to questions.', 'espx-seo' ) ), 'V2 p.9 y 115', array( 'every' => 180 ) );
		self::add(
			'links',
			4,
			'offsite',
			__( 'Earn quality mentions and links', 'espx-seo' ),
			__( 'One reference from your sector is worth more than a hundred unrelated links.', 'espx-seo' ),
			array(
				__( 'List media, blogs, associations and related suppliers.', 'espx-seo' ),
				__( 'Offer something useful: an original article, your own data, an expert interview, a webinar or a sponsorship.', 'espx-seo' ),
				__( 'Stay away from press releases repeated on dozens of sites and from buying links.', 'espx-seo' ),
			),
			'V1 p.102',
			array( 'every' => 90 )
		);

		/* ---------- Medición ---------- */
		self::add(
			'alerts',
			4,
			'measure',
			__( 'Set up alerts and annotations', 'espx-seo' ),
			__( 'Without alerts, you find out about a drop a month later.', 'espx-seo' ),
			array(
				__( 'Turn on Search Console emails and a regular crawl with an external tool.', 'espx-seo' ),
				__( 'Note the date of each major change in Analytics.', 'espx-seo' ),
			),
			'V1 p.73'
		);
		self::add(
			'kpis',
			4,
			'measure',
			__( 'Set the indicators you will track', 'espx-seo' ),
			__( 'Rankings and clicks no longer tell the whole story.', 'espx-seo' ),
			array(
				__( 'Choose a few: searches for your brand, mentions, visibility against competitors, visits from assistants and assisted sales.', 'espx-seo' ),
				__( 'Separate brand from non-brand and analyze by category and margin.', 'espx-seo' ),
				__( 'Review them together once a month.', 'espx-seo' ),
			),
			'V2 p.117',
			array( 'every' => 30 )
		);
		self::add(
			'llm',
			4,
			'measure',
			__( 'Ask AI assistants about your brand', 'espx-seo' ),
			__( 'If they give outdated facts or quote others, you know what to fix.', 'espx-seo' ),
			array(
				__( 'Prepare ten fixed questions: what your brand is, what they recommend in your category, you versus a competitor.', 'espx-seo' ),
				__( 'Ask them in ChatGPT, Gemini and Perplexity in a new session.', 'espx-seo' ),
				__( 'Note whether they mention you, link to your website and which sources they use. Repeat them every month without changing them.', 'espx-seo' ),
			),
			'V2 p.117',
			array(
				'check' => 'llm',
				'link'  => 'admin.php?page=espx-seo-stats',
				'every' => 30,
			)
		);
		self::add(
			'ai_reports',
			4,
			'measure',
			__( 'Read the AI reports in Search Console and Bing', 'espx-seo' ),
			__( 'They are first-hand data on which pages AI answers show, without asking the assistants one by one.', 'espx-seo' ),
			array(
				__( 'In Search Console, open Insights and look at the query groups that made you appear in AI Overviews and AI Mode.', 'espx-seo' ),
				__( 'In Bing Webmaster Tools, open AI Performance: it shows the cited pages and the queries that led to them.', 'espx-seo' ),
				__( 'If a query cites a page that isn’t the best one, improve the right page and link to it.', 'espx-seo' ),
			),
			'',
			array( 'every' => 30 )
		);
		self::add( 'cycle', 4, 'measure', __( 'Review priorities every quarter', 'espx-seo' ), __( 'The work doesn’t end on day 90: measure, adjust and prioritize again.', 'espx-seo' ), array( __( 'Compare the results with what you expected from each action.', 'espx-seo' ), __( 'Choose the three tasks with the most impact and least effort for the next quarter.', 'espx-seo' ) ), 'V1 p.73 · V2 p.115', array( 'every' => 90 ) );

		if ( ! Plugin::woo() ) {
			self::$items = array_filter( self::$items, static fn( $item ) => ! $item['woo'] );
		}
		self::$items = (array) apply_filters( 'espx_seo_checklist', self::$items );
		return self::$items;
	}
}
