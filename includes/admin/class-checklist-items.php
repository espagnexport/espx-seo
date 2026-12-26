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
	 * Fases de la hoja de ruta.
	 *
	 * @return array
	 */
	public static function phases(): array {
		return array(
			1 => 'Fase 1 · Base técnica (días 1-20)',
			2 => 'Fase 2 · Demanda y catálogo (días 20-45)',
			3 => 'Fase 3 · Activos citables (días 45-70)',
			4 => 'Fase 4 · Distribución y medición (días 70-90)',
		);
	}

	/**
	 * Áreas en las que se agrupan las acciones.
	 *
	 * @return array
	 */
	public static function areas(): array {
		return array(
			'demand'  => 'Cliente, mercado y palabras clave',
			'arch'    => 'Arquitectura y enlazado',
			'tech'    => 'Rastreo, indexación y URL',
			'perf'    => 'Rendimiento',
			'home'    => 'Portada y listados',
			'product' => 'Fichas y catálogo',
			'content' => 'Contenido y blog',
			'ai'      => 'Uso de la IA y agentes de compra',
			'trust'   => 'Empresa y confianza',
			'offsite' => 'Marca y autoridad fuera de la web',
			'measure' => 'Medición y seguimiento',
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
			'Definir al cliente ideal',
			'Sin saber a quién le hablas, es fácil atraer visitas que no compran.',
			array(
				'Describe a una sola persona con datos reales de clientes o, si la tienda es nueva, con investigación.',
				'Anota qué problema tiene, qué quiere conseguir, qué ve y oye, qué le frena, qué límites tiene y cuánto sabe del producto.',
				'Escribe las cinco preguntas que haría antes de comprarte. Serán tus primeras preguntas frecuentes.',
			),
			'V1 p.14 · V2 p.21',
			array( 'every' => 365 )
		);
		self::add(
			'journey',
			2,
			'demand',
			'Dibujar el recorrido del cliente y sus puntos de contacto',
			'La decisión no sigue una línea recta: la gente explora, compara, retrocede y vuelve. Conviene saber qué influye en cada momento.',
			array(
				'Lista todos los momentos de contacto: búsqueda, redes, vídeo, reseñas, ficha, pago, entrega y posventa.',
				'Junto a cada uno, apunta la emoción, la duda y el canal que más pesa.',
				'Marca los puntos de fricción (pago largo, envío poco claro, ficha pobre) y asigna una mejora a cada uno.',
			),
			'V1 p.18 · V2 p.23',
			array( 'every' => 365 )
		);
		self::add(
			'market',
			2,
			'demand',
			'Analizar tendencias, oportunidades y retos del sector',
			'Las necesidades que nadie resuelve son la vía de entrada más barata.',
			array(
				'Revisa foros, redes, reseñas ajenas y las búsquedas internas de tu tienda.',
				'Anota tres tendencias que afecten a tu cliente, tres necesidades mal resueltas y tres riesgos.',
				'Convierte cada necesidad en una idea de guía, categoría o producto.',
			),
			'V1 p.20',
			array( 'every' => 180 )
		);
		self::add(
			'competitors',
			2,
			'demand',
			'Comparar tu web con la de tres competidores',
			'No es para copiar, sino para ver qué dejan sin hacer.',
			array(
				'Elige tres que aparezcan en Google para tus búsquedas, no solo los que conoces.',
				'Compara categorías, fichas, blog, reseñas, navegación y confianza en una tabla de puntos fuertes y débiles.',
				'Extrae las palabras clave en las que ellos aparecen y tú no.',
			),
			'V1 p.21 y 29',
			array( 'every' => 180 )
		);
		self::add(
			'research',
			2,
			'demand',
			'Hacer el estudio de palabras clave',
			'Las herramientas de IA no conocen volúmenes reales: hace falta una fuente de datos.',
			array(
				'Reúne términos de Search Console, el buscador interno, el catálogo, la competencia y una herramienta SEO.',
				'Guarda en una hoja: término, volumen, dificultad, intención, momento del recorrido, módulos que muestra Google y tipo de página que lo resuelve.',
				'Separa los términos amplios de los específicos (cola larga): estos tienen menos búsquedas, pero más intención.',
			),
			'V1 p.29 · V2 p.51',
			array( 'every' => 180 )
		);
		self::add(
			'objections',
			2,
			'demand',
			'Separar señales de compra y objeciones',
			'Quien busca «opiniones» o «devolución» está a punto de decidir y tiene un freno.',
			array(
				'Compra: mejor, comparativa, precio, oferta, «para» + uso.',
				'Objeción: caro, garantía, tarda, no funciona, es fiable, alternativas.',
				'Crúzalo con devoluciones, abandono de carrito y consultas a atención al cliente.',
				'Responde cada objeción en la ficha o la categoría, antes de que el usuario se vaya a buscarla.',
			),
			'V2 p.59'
		);
		self::add(
			'serp',
			2,
			'demand',
			'Mirar qué muestra Google para tus búsquedas principales',
			'La página de resultados te dice qué formato espera el usuario: tienda, guía, vídeo, mapa o respuesta directa.',
			array(
				'Busca en una ventana privada tus diez términos principales.',
				'Anota si salen productos, vídeos, preguntas, mapa, redes o respuesta de IA.',
				'Adapta el tipo de página: si solo salen categorías, no intentes posicionar un artículo.',
			),
			'V2 p.25 y 37',
			array( 'every' => 180 )
		);
		self::add(
			'keywords',
			2,
			'demand',
			'Asignar palabra clave, intención y fase a cada URL',
			'Cada página debe responder a una sola intención y cada intención, a una sola página.',
			array(
				'Categorías para búsquedas amplias; filtros para las intermedias; fichas para las muy concretas.',
				'Rellena la palabra clave en el editor masivo, empezando por las categorías.',
				'Si dos páginas comparten término, únelas con un 301 o diferencia su enfoque.',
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
			'Priorizar por negocio y no solo por volumen',
			'Un término con pocas búsquedas y buen margen puede valer más que uno muy popular.',
			array(
				'Puntúa del 1 al 5: potencial de negocio, cercanía a la compra, oportunidad real, valor que puedes aportar y esfuerzo.',
				'Suma los cuatro primeros, resta el esfuerzo y ordena.',
				'Trabaja las diez primeras y vuelve a puntuar con datos de Search Console.',
			),
			'V2 p.38',
			array( 'every' => 90 )
		);

		/* ---------- Arquitectura ---------- */
		self::add(
			'map',
			2,
			'arch',
			'Pasar de una lista de palabras a un mapa de temas',
			'Los buscadores y asistentes confían más en quien cubre un tema completo.',
			array(
				'Elige un tema central y su página principal (una categoría o una guía amplia).',
				'Añade los subtemas que resuelven dudas concretas y los contenidos que ayudan a decidir: comparativas, guías, preguntas.',
				'Enlaza cada subtema con la página principal y con sus hermanos.',
			),
			'V2 p.32 y 41'
		);
		self::add(
			'menu',
			1,
			'arch',
			'Revisar el menú y los nombres de las categorías',
			'El menú debe usar las palabras del cliente, no la jerga de la empresa.',
			array(
				'Compara cada nombre del menú con tu estudio de palabras clave.',
				'Deja a la vista las categorías principales y agrupa el resto con lógica.',
				'Pide a alguien ajeno que encuentre tres productos sin ayuda.',
			),
			'V1 p.35 y 76',
			array(
				'check' => 'menu',
				'link'  => 'nav-menus.php',
			)
		);
		self::add(
			'depth',
			1,
			'arch',
			'Comprobar que lo importante está a pocos clics',
			'Lo que queda lejos de la portada se rastrea menos y se encuentra peor.',
			array(
				'Dibuja el camino desde la portada hasta tus productos principales.',
				'Si hacen falta más de cinco clics, añade enlaces desde la portada, la categoría madre o una guía.',
				'Enlaza las páginas huérfanas o retíralas.',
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
			'Cambiar los textos de enlace genéricos',
			'«Haz clic aquí» no dice nada a quien lee ni a quien rastrea.',
			array(
				'Sustituye «ver más» o «aquí» por el nombre de lo que hay al otro lado.',
				'No enlaces a resultados con filtros o parámetros: usa la categoría o la faceta estratégica.',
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
			'Decidir qué filtros merecen una página propia',
			'Cada combinación de filtros puede crear una URL. Solo unas pocas tienen demanda.',
			array(
				'Indexa una combinación solo si se busca, tiene productos suficientes y estables y puedes darle un texto propio.',
				'Ejemplo: «zapatos rojos» puede tener sentido; «zapatos talla 43», no.',
				'Declárala en Ajustes → Indexación con título, descripción y texto. El resto queda fuera del índice.',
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
			'Limpiar las etiquetas',
			'Las etiquetas creadas sin control repiten categorías y se quedan con uno o dos contenidos.',
			array(
				'Borra las que no se usan y une las que significan lo mismo.',
				'Si una coincide con una categoría o un filtro, redirígela hacia allí.',
				'Pon texto e indexa solo las que respondan a una búsqueda real.',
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
			'Analizar todo el contenido',
			'Es el punto de partida: sin él, varias comprobaciones de esta lista no tienen datos.',
			array( 'Abre Auditoría y pulsa «Analizar todo el contenido».', 'Repítelo cada mes y después de cambios grandes.' ),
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
			'Dar de alta Search Console y Bing Webmaster Tools',
			'Son la única forma de saber qué ven de verdad los buscadores.',
			array(
				'Verifica el dominio en ambas herramientas.',
				'Envía el sitemap: /wp-sitemap.xml',
				'Activa los avisos por correo.',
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
			'Revisar qué está indexado y qué no',
			'Hay páginas que entran en el índice sin querer y otras importantes que se quedan fuera.',
			array(
				'En Search Console abre Indexación → Páginas y lee los motivos de exclusión.',
				'No te alarmes por las que excluyes a propósito (noindex, redirecciones); vigila los cambios de tendencia.',
				'Mira también la lista de indexadas: si aparecen filtros, búsquedas o páginas de prueba, corrígelo.',
			),
			'V1 p.65 · V2 p.84',
			array( 'every' => 30 )
		);
		self::add(
			'robots',
			1,
			'tech',
			'Comprobar qué bloqueas y por qué',
			'Un robots.txt copiado o un noindex «de prueba» olvidado pueden borrar la web de Google.',
			array(
				'Abre /robots.txt y asegúrate de entender cada línea.',
				'No bloquees una URL que quieras desindexar: el buscador tiene que entrar para leer el noindex.',
				'Decide si permites los bots de entrenamiento de IA; los de búsqueda con IA conviene dejarlos entrar.',
			),
			'V1 p.67 · V2 p.92',
			array(
				'check' => 'robots',
				'link'  => $set . 'crawl',
				'every' => 90,
			)
		);
		self::add(
			'legal',
			1,
			'tech',
			'Elegir las páginas legales que no deben salir en Google',
			'Privacidad, cookies o términos no atraen a nadie desde el buscador.',
			array( 'Márcalas en Ajustes → Indexación. Seguirán accesibles para el cliente.' ),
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
			'Unificar el dominio: https, www y barra final',
			'Si la web responde en varias direcciones, todo el sitio está duplicado.',
			array(
				'Escribe en el navegador las versiones http://, con www y sin www: todas deben acabar en la misma.',
				'La redirección tiene que ser 301 y de un solo salto. Se configura en el hosting, la CDN o el .htaccess.',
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
			'Definir la estructura de URL y no tocarla sin plan',
			'Cada cambio de URL es una mudanza para Google.',
			array(
				'Corta, legible, con guiones y con la palabra clave: /agendas/agenda-escolar-a5/',
				'Si la web ya tiene tráfico, haz un inventario y prepara las redirecciones antes de cambiar nada.',
				'No cambies URL solo porque sean largas si ya posicionan.',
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
			'Decidir el destino de los errores 404',
			'Llevarlo todo a la portada confunde al usuario y Google lo trata como un error.',
			array(
				'Si hay algo muy parecido: 301 hacia allí.',
				'Si no hay sustituto ni enlaces externos: 410.',
				'Corrige también el enlace interno que apunta a la URL rota.',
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
			'Confirmar que el contenido no depende de JavaScript',
			'Si el precio o la descripción solo aparecen al ejecutar scripts, un buscador o un asistente puede no verlos.',
			array(
				'Abre una ficha y mira el código fuente (Ctrl+U): busca el nombre, el precio y la descripción.',
				'Usa «Inspeccionar URL» en Search Console para ver la página como Google.',
				'Si falta algo, pide a desarrollo que lo sirva en el HTML inicial.',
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
			'Validar los datos estructurados de cada plantilla',
			'Un marcado que contradice lo que se ve resta más confianza que no tenerlo.',
			array(
				'Pasa por la prueba de resultados enriquecidos de Google una portada, una categoría, una ficha y un artículo.',
				'Comprueba que precio, stock y valoraciones coinciden con lo visible.',
				'Repite la prueba al cambiar de tema o al instalar un plugin que añada marcado.',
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
			'Revisar las versiones por idioma o país',
			'hreflang solo funciona si cada versión enlaza a las demás y a sí misma, y si las URL existen.',
			array(
				'Abre tres páginas en cada idioma y comprueba que la equivalencia es correcta.',
				'Traduce también título, descripción, preguntas frecuentes y URL.',
				'Si solo vendes en un idioma, marca «No aplica».',
			),
			'V1 p.44 y 72',
			array( 'check' => 'languages' )
		);
		self::add(
			'deploy',
			1,
			'tech',
			'Fijar una revisión antes y después de cada cambio técnico',
			'Los errores que se corrigen sin documentar vuelven en la siguiente actualización.',
			array(
				'Prueba primero en una copia de la web.',
				'Antes y después revisa: títulos únicos, canonical, robots, hreflang y datos estructurados.',
				'Anota la fecha y el motivo del cambio donde lo vea todo el equipo.',
			),
			'V1 p.73'
		);
		self::add(
			'prune',
			2,
			'tech',
			'Retirar las páginas que no aportan',
			'Una web no es un museo: lo que no tiene visitas ni utilidad diluye al resto.',
			array(
				'Cruza Search Console y analítica: busca URL sin clics ni ventas en 12 meses.',
				'Decide: mejorar, unir con otra (301), sacar del índice o eliminar.',
				'Antes de borrar, comprueba si tiene enlaces externos o es de temporada.',
			),
			'V1 p.72',
			array( 'every' => 180 )
		);

		/* ---------- Rendimiento ---------- */
		self::add(
			'hosting',
			1,
			'perf',
			'Valorar si el hosting está a la altura',
			'Ninguna optimización hace la web más rápida que su servidor.',
			array(
				'Pide a tu proveedor: PHP actualizado, HTTP/2 o HTTP/3, discos SSD y caché en servidor.',
				'Pregunta qué ocurre en los picos de campaña y si ofrecen CDN.',
				'Si vendes en varios países, mide la carga desde cada uno.',
			),
			'V1 p.49 · V2 p.101',
			array( 'check' => 'hosting' )
		);
		self::add(
			'vitals',
			1,
			'perf',
			'Medir la velocidad y fijar objetivos',
			'Lo que se percibe es lo que cuenta: carga hasta 2,5 s, respuesta hasta 200 ms y saltos visuales hasta 0,1.',
			array(
				'Mide portada, una categoría y una ficha en móvil desde Mediciones.',
				'Corrige lo que esté en rojo y vuelve a medir. No persigas el 100.',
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
			'Aligerar las imágenes antes de subirlas',
			'Suelen ser el mayor peso de una tienda.',
			array(
				'Redúcelas al tamaño en que se van a ver y comprímelas.',
				'Usa WebP o AVIF; puedes activar WebP en Ajustes → Contenido y URL.',
				'Reemplaza primero las de la portada y las más visitadas.',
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
			'Hacer inventario de scripts de terceros',
			'Cada píxel, chat, mapa o fuente externa añade espera y depende de otro servidor.',
			array(
				'Lista todos y anota quién los usa y para qué. Elimina los que nadie defienda.',
				'Carga el resto solo donde hace falta: el mapa en contacto, el píxel en el pago.',
				'Aloja las fuentes en tu servidor.',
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
			'Revisar el tema y los plugins',
			'No importa tanto cuántos hay como lo que hace cada uno.',
			array(
				'Borra los inactivos y los que dupliquen funciones.',
				'Usa Query Monitor en una copia para localizar los que más consultas hacen.',
				'Si el tema trae docenas de funciones que no usas, valora uno más ligero.',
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
			'Probar la compra en un móvil corriente',
			'Tu fibra y tu ordenador no son los de tu cliente.',
			array(
				'Con datos móviles y un teléfono modesto, busca un producto, filtra, elige variante y llega al pago.',
				'Anota esperas, botones que se mueven y filtros que no responden.',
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
			'Escribir el título y la descripción de la portada',
			'Es la URL más visible y la primera impresión en el buscador.',
			array( 'Título: palabra clave principal y marca, hasta 60 caracteres.', 'Descripción: qué vendes, a quién y por qué a ti, hasta 160 caracteres.' ),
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
			'Explicar en la portada qué vendes',
			'Sin una frase clara, ni el usuario ni Google saben de qué va la tienda.',
			array(
				'Un único H1 con la palabra clave principal.',
				'Una presentación breve con lo que ofreces y lo que te diferencia.',
				'Beneficios a la vista: envío, garantía, atención.',
			),
			'V1 p.75',
			array( 'check' => 'home_text' )
		);
		self::add(
			'home_links',
			1,
			'home',
			'Enlazar desde la portada lo que quieres vender',
			'La portada es la página con más autoridad: reparte hacia donde apunta.',
			array(
				'Enlaces a las categorías principales, a novedades y a ofertas.',
				'Un módulo de más vendidos y otro con los últimos artículos.',
				'Si el enlace es una imagen, su texto alternativo debe decir adónde lleva.',
			),
			'V1 p.75',
			array( 'check' => 'home_links' )
		);
		self::add( 'home_banner', 1, 'home', 'Mantener el banner principal ligero y al día', 'Una promoción caducada transmite abandono y un carrusel pesado frena la carga.', array( 'Una sola idea y un solo botón.', 'Revisa la fecha de la campaña y el peso de la imagen.' ), 'V1 p.76', array( 'every' => 30 ) );
		self::add(
			'search',
			1,
			'home',
			'Tener el buscador a la vista y con buenos resultados',
			'Quien busca dentro de la tienda suele querer comprar.',
			array(
				'Visible sin abrir menús, también en el móvil.',
				'Prueba diez búsquedas reales, con erratas y sinónimos.',
				'Revisa las búsquedas sin resultados y añade sinónimos, productos o contenido. Si tu buscador no autocompleta, valora uno que lo haga.',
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
			'Revisar lo que muestra cada producto en el listado',
			'El usuario decide en segundos si entra en una ficha.',
			array(
				'Nombre legible, imagen de calidad, precio, disponibilidad, valoración y botón claro.',
				'Que se vea igual en todas las tarjetas y también en el móvil.',
				'Valora mostrar 24 productos por página en vez de 12 para reducir la profundidad.',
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
			'Comprobar la paginación o el «cargar más»',
			'Si los productos solo aparecen al hacer scroll, el buscador verá los primeros y nada más.',
			array(
				'Desactiva JavaScript y mira si puedes llegar a la segunda página.',
				'Si usas scroll infinito, debe haber también enlaces a las páginas.',
				'En categorías muy grandes, crea subcategorías.',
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
			'Dar contenido útil a las categorías clave',
			'Una categoría que solo muestra productos se parece demasiado a las demás.',
			array(
				'Dos o tres frases arriba que ayuden a elegir.',
				'Debajo: criterios de compra, tabla comparativa, preguntas frecuentes y enlaces a subcategorías.',
				'Si un texto no ayuda a decidir, bórralo. El relleno resta.',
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
			'Definir qué categorías se complementan',
			'Un experto sabe qué va con qué. Ese criterio no se puede deducir solo.',
			array(
				'Para cada categoría apunta: lo que se usa junto a ella, sus alternativas y sus versiones más específicas.',
				'Guárdalo en «Categorías relacionadas» con su peso: 0,9 directa, 0,7 complemento, 0,5 afinidad, 0,3 débil.',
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
			'Sustituir los textos del proveedor',
			'Si diez tiendas publican el mismo texto, no hay motivo para mostrar la tuya.',
			array(
				'Empieza por los productos que más margen dejan.',
				'Descripción corta con los beneficios; larga con características, usos, cuidados y garantía.',
				'Añade lo que solo tú sabes: dudas habituales, talla real, con qué combina.',
				'Para saber si está copiado, busca una frase entre comillas en Google.',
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
			'Escribir «Qué es» y «Para quién es» en los productos prioritarios',
			'Una frase completa y concreta es lo que un asistente puede citar.',
			array(
				'Qué es: nombre, categoría y uso. «X es una zapatilla de running para asfalto con drop de 8 mm».',
				'Para quién: usuario, necesidad y beneficio.',
				'Evita «este modelo» o «alta calidad»: fuera de la página no significan nada.',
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
			'Adaptar la ficha a quien se informa, compara o compra',
			'No todos llegan con la misma necesidad.',
			array(
				'Para quien se informa: beneficios explicados y preguntas resueltas.',
				'Para quien compara: tabla y diferencias concretas.',
				'Para quien compra: precio, stock, envío y botón visibles. Avisa de pocas unidades solo si es verdad.',
			),
			'V2 p.71',
			array( 'woo' => true )
		);
		self::add(
			'attributes',
			2,
			'product',
			'Convertir adjetivos en datos',
			'Un comparador o un agente de compra no puede filtrar por «ligero», pero sí por 280 g.',
			array(
				'Peso, medidas, material, color y talla como atributos con unidades y nombres normalizados.',
				'Usa siempre el mismo valor: no «rojo», «Rojo» y «rojizo».',
				'Completa variantes, marca y especificaciones comparables.',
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
			'Conseguir los códigos GTIN o MPN',
			'Permiten reconocer que tu producto es el mismo que aparece en otras fuentes.',
			array(
				'Pide a cada proveedor el código de barras (GTIN/EAN) o la referencia del fabricante.',
				'No los inventes. Si el producto es artesanal o propio y no tiene, déjalo vacío.',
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
			'Completar las fotos y los vídeos',
			'Varias vistas y un uso real reducen dudas y devoluciones.',
			array(
				'Producto solo, detalle, escala y en uso.',
				'Texto alternativo escrito a mano en la foto principal: qué se ve, con el nombre del producto.',
				'Un vídeo breve en los productos que haya que demostrar. Indica su fecha en la ficha.',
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
			'Preparar comparativas que ayuden a elegir',
			'Listar características no basta: hay que decir para quién es cada opción.',
			array(
				'Elige productos entre los que duden tus clientes.',
				'Escribe en cada uno su «Mejor para…»: empezar, uso profesional, ahorrar.',
				'Sé honesto con las desventajas.',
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
			'Elegir complementos y versiones superiores',
			'Los enlaces entre fichas venden y reparten autoridad.',
			array( 'En Datos del producto → Productos vinculados, añade ventas cruzadas y dirigidas.', 'Que sean compatibles de verdad y tengan stock.' ),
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
			'Decidir qué pasa con cada producto agotado',
			'Borrar una ficha con visitas o enlaces tira a la basura lo que había ganado.',
			array(
				'¿Volverá? Mantén la ficha, indica la fecha y ofrece aviso de reposición.',
				'¿No volverá, pero tiene visitas? Márcalo como descatalogado con alternativas; después redirigirá.',
				'¿Tiene enlaces externos? Indica un destino 301 muy parecido.',
				'¿Sin visitas, enlaces ni sustituto? Retirado (410).',
				'En los de temporada, compara con los mismos meses de otros años antes de decidir.',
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
		self::add( 'ads_stock', 2, 'product', 'Pausar los anuncios de lo que no se puede comprar', 'Pagar clics hacia un producto agotado cuesta dinero y frustra.', array( 'Acuerda con quien lleva las campañas un aviso cuando se agote un producto.', 'Si hay stock en tienda física, dilo en la ficha.' ), 'V1 p.92', array( 'woo' => true ) );
		self::add(
			'sync',
			2,
			'product',
			'Comparar precio y stock en todos los canales',
			'La contradicción entre canales es peor que la falta de un dato.',
			array(
				'Elige diez productos y compara web, carrito, Merchant Center y marketplaces.',
				'Si no coinciden, busca qué sistema manda y cada cuánto sincroniza.',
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
			'Ordenar los encabezados',
			'Los encabezados son el índice de la página, no una forma de agrandar letras.',
			array(
				'Un solo H1, que normalmente ya pone el tema.',
				'H2 para cada bloque y H3 dentro de ellos, sin saltos ni títulos vacíos.',
				'Redáctalos como la duda que resuelven.',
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
			'Reescribir los contenidos clave en bloques citables',
			'Los asistentes leen fragmentos sueltos. Cada bloque debe entenderse solo.',
			array(
				'Empieza cada apartado con la respuesta; los matices, después.',
				'Una idea por párrafo. Usa listas, pasos y tablas cuando ordenen.',
				'Nombra las cosas: evita «esto» o «lo anterior».',
				'Prueba: copia un párrafo en un documento vacío. ¿Se entiende?',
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
			'Publicar preguntas frecuentes reales',
			'Resuelven la duda antes de que el cliente se vaya a buscar la respuesta.',
			array(
				'Sácalas de correos, llamadas, reseñas y búsquedas internas.',
				'Responde en la primera frase, sin tecnicismos.',
				'Distintas para cada categoría o producto; agrupa por temas las de envíos, pagos y devoluciones.',
			),
			'V1 p.86 · V2 p.67',
			array( 'check' => 'faq' )
		);
		self::add(
			'blog',
			3,
			'content',
			'Planificar un calendario de contenidos',
			'El blog atrae a quien aún no sabe qué producto necesita.',
			array(
				'Alterna guías de compra, comparativas, consejos de uso y listas.',
				'Cada artículo responde a una pregunta y enlaza a su categoría o producto.',
				'Acompaña con fotos propias, vídeo o infografía.',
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
			'Enlazar los artículos con la tienda',
			'Un artículo con visitas y sin enlaces a producto es una oportunidad perdida.',
			array( 'Añade enlaces naturales dentro del texto a categorías y fichas.', 'Rellena «Productos recomendados» en cada entrada.' ),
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
			'Actualizar los contenidos antiguos',
			'Recuperar una página que ya funcionó cuesta menos que crear otra.',
			array(
				'En Search Console → Rendimiento, compara los últimos 3 meses con los mismos del año anterior.',
				'Prioriza las que más clics han perdido: actualiza datos, imágenes y enlaces.',
				'Si está entre los cinco primeros y recibe pocos clics, mejora título y descripción.',
				'Cambia la fecha solo si has mejorado el contenido.',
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
			'Añadir datos propios, pruebas y casos de uso',
			'Lo que cualquiera puede escribir, cualquiera puede sustituir.',
			array(
				'Pregunta a ventas y atención al cliente qué se repite cada semana.',
				'Aporta cifras propias, fotos de pruebas, resultados y limitaciones.',
				'Cita las fuentes externas y pon fecha.',
			),
			'V2 p.47'
		);
		self::add(
			'assets',
			3,
			'content',
			'Crear un recurso que otros quieran enlazar',
			'Las guías, calculadoras y estudios propios atraen menciones durante años.',
			array(
				'Elige uno: guía paso a paso, glosario, lista de comprobación, calculadora, infografía o estudio con tus datos.',
				'Que resuelva un problema real del cliente, como acertar con la talla.',
				'Publícalo en tu dominio, no en una plataforma ajena, y actualízalo cada año.',
			),
			'V1 p.103 · V2 p.114'
		);
		self::add(
			'campaigns',
			3,
			'content',
			'Preparar las campañas con antelación',
			'Black Friday o Navidad llegan todos los años: la página debe acumular fuerza de uno a otro.',
			array(
				'Una sola URL sin año: /black-friday/. No la borres ni la desindexes al terminar.',
				'Programa títulos y descripciones por fechas en el contenido.',
				'Fuera de campaña, deja recomendaciones y anuncia la próxima edición.',
				'Cambia banners y refuerza los enlaces internos unas semanas antes.',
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
			'Establecer una revisión humana del contenido hecho con IA',
			'La IA redacta con seguridad cosas que no son ciertas.',
			array(
				'Nombra a una persona responsable de aprobar cada texto.',
				'Revisa tono, datos técnicos, precios, medidas, compatibilidades y garantías.',
				'Elimina frases genéricas y estructuras repetidas entre fichas.',
			),
			'V2 p.79'
		);
		self::add(
			'ai_limits',
			3,
			'ai',
			'Acordar qué no se hace con IA',
			'Hay textos en los que un error tiene consecuencias legales o de seguridad.',
			array(
				'Nunca: reseñas inventadas.',
				'Solo con un especialista: políticas legales, salud, finanzas y seguridad del producto.',
				'Con voz propia: «Sobre nosotros» y los valores de la marca.',
			),
			'V2 p.75'
		);
		self::add(
			'ai_data',
			3,
			'ai',
			'Dar datos fiables a la IA antes de pedirle textos',
			'Sin una ficha técnica delante, rellena los huecos.',
			array(
				'Prepara una hoja con atributos reales y la voz del cliente.',
				'En la petición indica papel, objetivo, datos, límites y formato. Añade: «si falta un dato, dilo; no lo supongas».',
				'Pide un enfoque distinto por producto: precio, uso profesional, principiantes.',
			),
			'V2 p.55 y 77'
		);
		self::add(
			'agents',
			4,
			'ai',
			'Preparar el catálogo para los agentes de compra, sin precipitarse',
			'Los protocolos aún cambian. Los datos ordenados sirven para todos.',
			array(
				'Prioriza fichas completas, precio y stock fiables y políticas accesibles.',
				'Sigue la evolución de ACP (OpenAI y Stripe) y UCP (Google) en los países donde vendes.',
				'Evita desarrollos cerrados y desconfía de quien venda «SEO para agentes» como algo resuelto.',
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
			'Conectar el feed con Merchant Center',
			'Es la vía por la que Google recibe tu catálogo completo.',
			array( 'Activa el feed en Ajustes → Catálogo y stock.', 'Añade su dirección en Merchant Center y corrige los productos rechazados.' ),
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
			'Completar los datos de la empresa',
			'Si la web no dice quién eres, los asistentes lo deducirán de otras fuentes.',
			array( 'Rellena Ajustes → Entidad y confianza: descripción, dirección, contacto, logotipo y perfiles.' ),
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
			'Declarar devoluciones y envíos',
			'Son dos de las dudas que más frenan una compra.',
			array( 'Rellena plazo, coste y países. Deben coincidir con tu página de devoluciones y con el carrito.' ),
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
			'Reforzar «Quiénes somos»',
			'Es la página donde se comprueba quién está detrás.',
			array(
				'Actividad, historia, ubicación, equipo, especialización y contacto, con hechos comprobables.',
				'Fotos reales del equipo o del taller.',
				'Que cualquiera pueda verificar lo que afirmas.',
				'Si tu página tiene otro nombre y no se reconoce, indica su URL en Ajustes → Páginas clave.',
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
			'Completar el perfil de quienes firman',
			'Un contenido firmado por alguien con experiencia demostrable merece más confianza.',
			array( 'Biografía, cargo, temas, credenciales y perfiles en Usuarios → Perfil.', 'No firmes como «admin».' ),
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
			'Poner la información legal y de contacto a la vista',
			'El usuario busca en el pie cómo devolver, cómo pagar y a quién llamar.',
			array(
				'Enlaces a devoluciones, envíos, privacidad y contacto en todas las páginas.',
				'Teléfono o correo visibles. Puedes usar [espx_nap].',
				'Sellos y certificaciones solo si son tuyos y están vigentes.',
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
			'Repasar el pago de principio a fin',
			'Un pago largo o con pocas opciones rompe todo lo anterior.',
			array(
				'Haz un pedido real y cuenta los campos: quita los que no necesites.',
				'Ofrece varios métodos conocidos y comprar sin crear cuenta.',
				'Muestra el coste de envío antes del último paso.',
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
			'Poner en marcha la petición de reseñas',
			'Cuentan el número, la frecuencia, el detalle y que estén en varias plataformas.',
			array(
				'Envía un correo unos días después de la entrega, a todos los clientes por igual.',
				'Pide detalles: para qué lo usan, qué talla, qué mejorarían.',
				'Responde a todas, también a las malas. Modera el spam, no las críticas.',
				'Reparte entre tu web y tu perfil de Google.',
			),
			'V1 p.88 · V2 p.17',
			array(
				'check' => 'reviews',
				'link'  => 'edit-comments.php?comment_type=review',
				'woo'   => true,
				'every' => 90,
			)
		);
		self::add( 'press', 3, 'trust', 'Mostrar premios, certificados y apariciones en prensa', 'Lo que dicen otros convence más que lo que dices tú.', array( 'Reúne menciones, certificaciones y testimonios con nombre.', 'Enlaza a la fuente original siempre que exista.', 'Si eres distribuidor oficial, pide al fabricante que te incluya en su web.' ), 'V1 p.90 · V2 p.18', array( 'every' => 180 ) );

		/* ---------- Fuera de la web ---------- */
		self::add(
			'nap',
			4,
			'offsite',
			'Alinear nombre, dirección y teléfono en todas partes',
			'Datos distintos en cada sitio hacen dudar de que seas la misma empresa.',
			array(
				'Compara web, Perfil de Empresa de Google, LinkedIn, redes, directorios y plataformas de reseñas.',
				'Usa el mismo nombre, la misma dirección y la misma descripción de lo que haces.',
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
			'Optimizar los perfiles sociales',
			'Son tu primera capa de enlaces y de marca.',
			array( 'Descripción, logotipo y mensaje coherentes.', 'Enlaza también a tus cuatro o cinco secciones clave, no solo a la portada.' ),
			'V1 p.102',
			array(
				'check' => 'profiles',
				'link'  => $set . 'entity',
				'every' => 180,
			)
		);
		self::add( 'channels', 4, 'offsite', 'Elegir los canales donde decide tu cliente', 'La búsqueda también ocurre en YouTube, TikTok, Reddit o Amazon.', array( 'Pregunta a tus clientes dónde te descubrieron y dónde se informaron.', 'Elige dos canales y publica allí de forma constante; más es dispersarse.', 'Adapta el formato: demostraciones, comparativas y respuestas a dudas.' ), 'V2 p.9 y 115', array( 'every' => 180 ) );
		self::add(
			'links',
			4,
			'offsite',
			'Conseguir menciones y enlaces de calidad',
			'Vale más una referencia de tu sector que cien enlaces sin relación.',
			array(
				'Lista medios, blogs, asociaciones y proveedores afines.',
				'Propón algo útil: un artículo original, un dato propio, una entrevista a un experto, un webinar o un patrocinio.',
				'Huye de la nota de prensa repetida en decenas de webs y de la compra de enlaces.',
			),
			'V1 p.102',
			array( 'every' => 90 )
		);

		/* ---------- Medición ---------- */
		self::add(
			'alerts',
			4,
			'measure',
			'Configurar avisos y anotaciones',
			'Sin avisos, te enteras de una caída cuando ya ha pasado un mes.',
			array(
				'Activa los correos de Search Console y un rastreo periódico con una herramienta externa.',
				'Apunta en Analytics la fecha de cada cambio importante.',
			),
			'V1 p.73'
		);
		self::add(
			'kpis',
			4,
			'measure',
			'Fijar los indicadores que vas a seguir',
			'Posiciones y clics ya no cuentan toda la historia.',
			array(
				'Elige pocos: búsquedas de tu marca, menciones, presencia frente a competidores, visitas desde asistentes y ventas asistidas.',
				'Separa marca de no marca y analiza por categoría y margen.',
				'Revísalos juntos una vez al mes.',
			),
			'V2 p.117',
			array( 'every' => 30 )
		);
		self::add(
			'llm',
			4,
			'measure',
			'Preguntar por tu marca a los asistentes de IA',
			'Si dan datos viejos o citan a otros, ya sabes qué corregir.',
			array(
				'Prepara diez preguntas fijas: qué es tu marca, qué recomiendan en tu categoría, tú frente a un competidor.',
				'Hazlas en ChatGPT, Gemini y Perplexity en una sesión nueva.',
				'Anota si te mencionan, si enlazan a tu web y qué fuentes usan. Repítelas cada mes sin cambiarlas.',
			),
			'V2 p.117',
			array(
				'check' => 'llm',
				'link'  => 'admin.php?page=espx-seo-stats',
				'every' => 30,
			)
		);
		self::add( 'cycle', 4, 'measure', 'Revisar prioridades cada trimestre', 'El trabajo no acaba el día 90: se mide, se ajusta y se vuelve a priorizar.', array( 'Compara los resultados con lo que esperabas de cada acción.', 'Elige las tres tareas con más impacto y menos esfuerzo para el siguiente trimestre.' ), 'V1 p.73 · V2 p.115', array( 'every' => 90 ) );

		if ( ! Plugin::woo() ) {
			self::$items = array_filter( self::$items, static fn( $item ) => ! $item['woo'] );
		}
		self::$items = (array) apply_filters( 'espx_seo_checklist', self::$items );
		return self::$items;
	}
}
