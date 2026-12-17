/**
 * Navigation menu: paste this snippet once, then use the shortcode anywhere.
 *
 * Shortcode:  [site_nav]                          uses your first menu from Appearance > Menus
 *             [site_nav menu="Main Menu"]         a menu by name, slug or ID
 *             [site_nav location="primary"]       a menu location registered by your theme
 *
 * Optional:   ink="primary"                     link color: a global color name (primary, secondary, text, accent) or a color like #15355B
 *             accent="accent"                   hover/active/chevron color (same options)
 *             toggle_bg="#F39126"               hamburger background (default: the accent color)
 *             toggle_icon="#ffffff"             hamburger icon color (default: white or dark, whichever is readable)
 *             breakpoint="900"                  screen width (px) at which the mobile menu starts
 *
 * Menu items and submenus (two levels) come from the WordPress dashboard.
 * Colors are picked up automatically from Elementor Global Colors (or a block theme's palette).
 * You can use the shortcode more than once on a page (for example in a desktop and a mobile header).
 */

if ( ! class_exists( 'SiteNav_Walker' ) && class_exists( 'Walker_Nav_Menu' ) ) {

	class SiteNav_Walker extends Walker_Nav_Menu {

		public function start_lvl( &$output, $depth = 0, $args = null ) {
			$output .= '<ul class="sitenav__sub">';
		}

		public function end_lvl( &$output, $depth = 0, $args = null ) {
			$output .= '</ul>';
		}

		public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
			$item    = $data_object;
			$classes = empty( $item->classes ) ? array() : (array) $item->classes;
			$active  = (bool) array_intersect( $classes, array(
				'current-menu-item', 'current-menu-parent', 'current-menu-ancestor',
				'current_page_item', 'current_page_parent', 'current_page_ancestor',
			) );
			$current = in_array( 'current-menu-item', $classes, true );
			$has_sub = ( 0 === $depth && in_array( 'menu-item-has-children', $classes, true ) );

			$li = array();
			if ( 0 === $depth ) {
				$li[] = 'sitenav__item';
				if ( $has_sub ) {
					$li[] = 'has-sub';
				}
			}
			if ( $active ) {
				$li[] = 'is-active';
			}

			$url   = ! empty( $item->url ) ? $item->url : '#';
			$attrs = ' href="' . esc_url( $url ) . '"';
			if ( ! empty( $item->target ) ) {
				$attrs .= ' target="' . esc_attr( $item->target ) . '"';
			}
			$rel = trim( ( '_blank' === $item->target ? 'noopener ' : '' ) . $item->xfn );
			if ( '' !== $rel ) {
				$attrs .= ' rel="' . esc_attr( $rel ) . '"';
			}
			if ( $current ) {
				$attrs .= ' aria-current="page"';
			}

			$output .= '<li' . ( $li ? ' class="' . esc_attr( implode( ' ', $li ) ) . '"' : '' ) . '>';
			$output .= '<a' . $attrs . '>' . esc_html( $item->title ) . '</a>';

			if ( $has_sub ) {
				$output .= '<button type="button" class="sitenav__sub-toggle" aria-expanded="false" aria-label="'
					. esc_attr( sprintf( 'Show %s submenu', $item->title ) )
					. '"><svg viewBox="0 0 12 8" aria-hidden="true"><path d="M1.5 1.5 6 6l4.5-4.5"/></svg></button>';
			}
		}
	}
}

if ( ! function_exists( 'sitenav_rgb' ) ) {

	/** Hex color (#rgb, #rrggbb or #rrggbbaa) to array( r, g, b ), or null. */
	function sitenav_rgb( $color ) {
		$c = ltrim( trim( (string) $color ), '#' );
		if ( preg_match( '/^[0-9a-f]{3}$/i', $c ) ) {
			$c = $c[0] . $c[0] . $c[1] . $c[1] . $c[2] . $c[2];
		} elseif ( preg_match( '/^[0-9a-f]{8}$/i', $c ) ) {
			$c = substr( $c, 0, 6 );
		}
		if ( ! preg_match( '/^[0-9a-f]{6}$/i', $c ) ) {
			return null;
		}
		return array( hexdec( substr( $c, 0, 2 ) ), hexdec( substr( $c, 2, 2 ) ), hexdec( substr( $c, 4, 2 ) ) );
	}

	/** Describes a color: the CSS to print, plus brightness (lum) and colorfulness (sat) when known. */
	function sitenav_color_info( $css, $hex = '' ) {
		$rgb  = sitenav_rgb( '' !== $hex ? $hex : $css );
		$info = array( 'css' => $css, 'hex' => '', 'lum' => null, 'sat' => 0 );
		if ( $rgb ) {
			$lin = array();
			foreach ( $rgb as $v ) {
				$v     = $v / 255;
				$lin[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
			}
			$max          = max( $rgb );
			$info['hex']  = strtolower( sprintf( '%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2] ) );
			$info['lum']  = 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
			$info['sat']  = $max ? ( $max - min( $rgb ) ) / $max : 0;
		}
		return $info;
	}

	/** The site's palette: Elementor Global Colors first, then a block theme's palette. */
	function sitenav_site_colors() {
		$found = array();

		if ( class_exists( '\Elementor\Plugin' ) ) {
			try {
				$plugin = \Elementor\Plugin::$instance;
				$kit    = ( $plugin && isset( $plugin->kits_manager ) ) ? $plugin->kits_manager->get_active_kit_for_frontend() : null;
				if ( $kit ) {
					foreach ( (array) $kit->get_settings_for_display( 'system_colors' ) as $row ) {
						if ( empty( $row['_id'] ) || empty( $row['color'] ) || ! sitenav_rgb( $row['color'] ) ) {
							continue;
						}
						$slug           = sanitize_key( $row['_id'] );
						$hex            = trim( $row['color'] );
						$found[ $slug ] = sitenav_color_info( 'var(--e-global-color-' . $slug . ', ' . $hex . ')', $hex );
					}
				}
			} catch ( \Throwable $e ) {
				$found = array();
			}
		}

		if ( ! $found && function_exists( 'wp_get_global_settings' ) ) {
			foreach ( (array) wp_get_global_settings( array( 'color', 'palette', 'theme' ) ) as $row ) {
				if ( empty( $row['slug'] ) || empty( $row['color'] ) || ! sitenav_rgb( $row['color'] ) ) {
					continue;
				}
				$slug           = sanitize_key( $row['slug'] );
				$hex            = trim( $row['color'] );
				$found[ $slug ] = sitenav_color_info( 'var(--wp--preset--color--' . $slug . ', ' . $hex . ')', $hex );
			}
		}

		return $found;
	}

	/**
	 * Chooses the link color (a dark, brand-tinted color) and the accent color (the most vivid one)
	 * from the site palette. Returns array( ink, accent ); either can be null.
	 */
	function sitenav_pick( $colors ) {
		$ink    = null;
		$accent = null;

		foreach ( $colors as $c ) {
			if ( null !== $c['lum'] && $c['lum'] <= 0.25 && $c['sat'] >= 0.25 && ( ! $ink || $c['lum'] < $ink['lum'] ) ) {
				$ink = $c;
			}
		}
		if ( ! $ink ) {
			foreach ( $colors as $c ) {
				if ( null !== $c['lum'] && $c['lum'] <= 0.35 && ( ! $ink || $c['lum'] < $ink['lum'] ) ) {
					$ink = $c;
				}
			}
		}

		foreach ( $colors as $c ) {
			if ( null === $c['lum'] || ( $ink && $c['hex'] === $ink['hex'] ) ) {
				continue;
			}
			if ( $c['sat'] >= 0.45 && $c['lum'] >= 0.08 && $c['lum'] <= 0.75 && ( ! $accent || $c['sat'] > $accent['sat'] ) ) {
				$accent = $c;
			}
		}

		return array( $ink, $accent );
	}

	/** Turns a shortcode value (global color name, hex, or CSS color) into a color description, or null. */
	function sitenav_resolve( $value, $site ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return null;
		}
		$slug = sanitize_key( $value );
		if ( isset( $site[ $slug ] ) ) {
			return $site[ $slug ];
		}
		if ( preg_match( '/^#[0-9a-f]{3,8}$/i', $value ) ) {
			return sitenav_color_info( $value );
		}
		if ( preg_match( '/^(?:[a-z]+|(?:rgb|hsl)a?\([0-9\s.,%\/]+\))$/i', $value ) ) {
			return sitenav_color_info( $value );
		}
		return null;
	}
}

if ( ! function_exists( 'sitenav_shortcode' ) ) {

	function sitenav_shortcode( $atts ) {
		static $assets_done = false;
		static $count       = 0;

		$atts = shortcode_atts(
			array(
				'menu'        => '',
				'location'    => '',
				'ink'         => '',
				'accent'      => '',
				'toggle_bg'   => '',
				'toggle_icon' => '',
				'breakpoint'  => '900',
			),
			$atts,
			'site_nav'
		);

		++$count;
		$list_id = 'sitenav-list-' . $count;

		$bp = (int) $atts['breakpoint'];
		if ( $bp < 320 || $bp > 1920 ) {
			$bp = 900;
		}

		// Colors: shortcode values win, otherwise the site palette, otherwise the built-in defaults
		$site = sitenav_site_colors();
		list( $auto_ink, $auto_accent ) = sitenav_pick( $site );

		$ink       = sitenav_resolve( $atts['ink'], $site );
		$ink       = $ink ? $ink : $auto_ink;
		$accent    = sitenav_resolve( $atts['accent'], $site );
		$accent    = $accent ? $accent : $auto_accent;
		$toggle_bg = sitenav_resolve( $atts['toggle_bg'], $site );
		$toggle_fg = sitenav_resolve( $atts['toggle_icon'], $site );

		$vars = array();
		if ( $ink ) {
			$vars[] = '--sitenav-ink:' . $ink['css'];
		}
		if ( $accent ) {
			$vars[] = '--sitenav-accent:' . $accent['css'];
		}
		if ( $toggle_bg ) {
			$vars[] = '--sitenav-toggle-bg:' . $toggle_bg['css'];
		}
		if ( $toggle_fg ) {
			$vars[] = '--sitenav-toggle-fg:' . $toggle_fg['css'];
		} else {
			$bg_info = $toggle_bg ? $toggle_bg : $accent;
			$light   = ( $bg_info && null !== $bg_info['lum'] && $bg_info['lum'] > 0.5 );
			$vars[]  = '--sitenav-toggle-fg:' . ( $light ? '#111827' : '#ffffff' );
		}
		$style_attr = ' style="' . esc_attr( implode( ';', $vars ) ) . '"';

		$args = array(
			'echo'        => false,
			'container'   => false,
			'menu_id'     => $list_id,
			'menu_class'  => 'sitenav__list',
			'items_wrap'  => '<ul id="%1$s" class="%2$s">%3$s</ul>',
			'depth'       => 2,
			'fallback_cb' => false,
			'walker'      => new SiteNav_Walker(),
		);

		if ( '' !== $atts['location'] ) {
			$args['theme_location'] = sanitize_key( $atts['location'] );
		} elseif ( '' !== $atts['menu'] ) {
			$args['menu'] = $atts['menu'];
		}

		$menu = wp_nav_menu( $args );

		if ( ! $menu ) {
			return current_user_can( 'edit_theme_options' )
				? '<p><em>Site nav: no menu found. Create one in Appearance &gt; Menus.</em></p>'
				: '';
		}

		$out = '';

		// CSS and script are printed once per page
		if ( ! $assets_done ) {
			$assets_done = true;

			$css = <<<'SITENAVCSS'
  .sitenav {
    --sitenav-ink: #15355B;
    --sitenav-accent: #F39126;
    --sitenav-toggle-bg: var(--sitenav-accent);   /* hamburger background */
    --sitenav-toggle-fg: #FFFFFF;   /* hamburger icon color */
    --sitenav-toggle-r: 12px;       /* hamburger corner radius */
    position: relative;
    font-family: inherit;
  }

  /* Soft tints derived from the accent color (browsers without color-mix use these fallbacks) */
  .sitenav {
    --sitenav-tint: #f3f4f6;
    --sitenav-toggle-hover: var(--sitenav-toggle-bg);
  }

  @supports (background: color-mix(in srgb, red 50%, blue)) {
    .sitenav {
      --sitenav-tint: color-mix(in srgb, var(--sitenav-accent) 12%, #ffffff);
      --sitenav-toggle-hover: color-mix(in srgb, var(--sitenav-toggle-bg) 85%, #000000);
    }
  }

  .sitenav *,
  .sitenav *::before,
  .sitenav *::after { box-sizing: border-box; }

  .sitenav :where(ul) {
    margin: 0;
    padding: 0;
    list-style: none;
  }

  /* ===== Desktop ===== */
  .sitenav__list {
    display: flex;
    align-items: center;
    gap: 36px;
  }

  .sitenav__item {
    position: relative;
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0;
  }

  .sitenav .sitenav__list a {
    display: block;
    color: var(--sitenav-ink);
    font-size: 1.06rem;
    font-weight: 500;
    line-height: 1.3;
    text-decoration: none;
    text-transform: none;
    transition: color 0.2s ease;
  }

  .sitenav .sitenav__list a:hover,
  .sitenav .sitenav__list a:focus-visible,
  .sitenav .sitenav__item.is-active > a {
    color: var(--sitenav-accent);
  }

  .sitenav .sitenav__list a:focus-visible {
    outline: 2px solid var(--sitenav-accent);
    outline-offset: 4px;
    border-radius: 4px;
  }

  /* Chevron button next to "Services" */
  .sitenav .sitenav__sub-toggle,
  .sitenav .sitenav__sub-toggle:hover,
  .sitenav .sitenav__sub-toggle:focus {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 26px;
    height: 26px;
    margin: 0;
    padding: 0;
    background: transparent;
    border: 0;
    border-radius: 6px;
    box-shadow: none;
    color: var(--sitenav-accent);
    cursor: pointer;
  }

  .sitenav .sitenav__sub-toggle:focus-visible {
    outline: 2px solid var(--sitenav-accent);
    outline-offset: 2px;
  }

  .sitenav__sub-toggle svg {
    width: 12px;
    height: 12px;
    fill: none;
    stroke: currentColor;
    stroke-width: 3;
    stroke-linecap: round;
    stroke-linejoin: round;
    transition: transform 0.2s ease;
  }

  .sitenav__item.is-open > .sitenav__sub-toggle svg { transform: rotate(180deg); }

  /* Dropdown */
  .sitenav__sub {
    position: absolute;
    top: calc(100% + 10px);
    left: 50%;
    z-index: 9999;
    min-width: 240px;
    padding: 8px;
    background: #ffffff;
    border-radius: 14px;
    box-shadow: 0 12px 32px rgba(16, 24, 40, 0.16);
    opacity: 0;
    visibility: hidden;
    transform: translate(-50%, 6px);
    transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s;
  }

  /* Invisible bridge so the dropdown doesn't close while the mouse crosses the gap */
  .sitenav__sub::before {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    top: -12px;
    height: 12px;
  }

  .sitenav__item.is-open > .sitenav__sub {
    opacity: 1;
    visibility: visible;
    transform: translate(-50%, 0);
  }

  @media (hover: hover) and (min-width: 901px) {
    .sitenav__item.has-sub:hover > .sitenav__sub {
      opacity: 1;
      visibility: visible;
      transform: translate(-50%, 0);
    }
    .sitenav__item.has-sub:hover > .sitenav__sub-toggle svg { transform: rotate(180deg); }
  }

  .sitenav__sub li { margin: 0; }


  .sitenav .sitenav__sub a {
    padding: 11px 14px;
    border-radius: 10px;
    font-size: 1rem;
    white-space: nowrap;
  }

  .sitenav .sitenav__sub a:hover,
  .sitenav .sitenav__sub a:focus-visible {
    background: var(--sitenav-tint);
  }

  .sitenav .sitenav__sub li.is-active > a { color: var(--sitenav-accent); }

  /* Hamburger (hidden on desktop) */
  .sitenav .sitenav__toggle,
  .sitenav .sitenav__toggle:hover,
  .sitenav .sitenav__toggle:focus,
  .sitenav .sitenav__toggle:active {
    display: none;
    align-items: center;
    justify-content: center;
    width: 46px;
    height: 46px;
    margin: 0;
    padding: 0;
    background: var(--sitenav-toggle-bg);
    border: 0;
    border-radius: var(--sitenav-toggle-r);
    box-shadow: none;
    color: var(--sitenav-toggle-fg);
    cursor: pointer;
    -webkit-tap-highlight-color: transparent;
  }

  @media (hover: hover) {
    .sitenav .sitenav__toggle:hover { background: var(--sitenav-toggle-hover); }
  }

  .sitenav .sitenav__toggle:focus-visible {
    outline: 2px solid var(--sitenav-accent);
    outline-offset: 2px;
  }

  .sitenav__bars,
  .sitenav__bars::before,
  .sitenav__bars::after {
    display: block;
    width: 24px;
    height: 2px;
    background: currentColor;
    border-radius: 2px;
    transition: transform 0.25s ease, background 0.25s ease;
  }

  .sitenav__bars { position: relative; }
  .sitenav__bars::before,
  .sitenav__bars::after { content: ""; position: absolute; left: 0; }
  .sitenav__bars::before { top: -7px; }
  .sitenav__bars::after  { top: 7px; }

  .sitenav.is-open .sitenav__bars { background: transparent; }
  .sitenav.is-open .sitenav__bars::before { transform: translateY(7px) rotate(45deg); }
  .sitenav.is-open .sitenav__bars::after  { transform: translateY(-7px) rotate(-45deg); }

  /* ===== Mobile / tablet: dropdown panel, tap to open submenus ===== */
  @media (max-width: 900px) {
    .sitenav { display: flex; justify-content: flex-end; }
    .sitenav .sitenav__toggle,
    .sitenav .sitenav__toggle:hover,
    .sitenav .sitenav__toggle:focus,
    .sitenav .sitenav__toggle:active { display: flex; }

    .sitenav__list {
      position: fixed;
      top: 76px;
      left: 16px;
      z-index: 99999;
      display: none;
      flex-direction: column;
      align-items: stretch;
      gap: 0;
      width: min(340px, calc(100vw - 32px));
      max-height: calc(100vh - 110px);
      padding: 8px 24px;
      overflow-y: auto;
      background: #ffffff;
      border-radius: 16px;
      box-shadow: 0 16px 40px rgba(16, 24, 40, 0.2);
    }

    .sitenav.is-open .sitenav__list { display: flex; }

    .sitenav__item {
      flex-wrap: wrap;
      justify-content: space-between;
      gap: 0;
      border-bottom: 1px solid #eef1f5;
    }

    .sitenav__item:last-child { border-bottom: 0; }

    .sitenav .sitenav__list > .sitenav__item > a {
      flex: 1 1 0;
      min-width: 0;
      padding: 15px 0;
      font-size: 1.1rem;
    }

    .sitenav .sitenav__sub-toggle,
    .sitenav .sitenav__sub-toggle:hover,
    .sitenav .sitenav__sub-toggle:focus {
      width: 44px;
      height: 44px;
      margin-right: -12px;
    }

    .sitenav__sub {
      position: static;
      display: none;
      flex: 0 0 100%;
      min-width: 0;
      margin: 0 0 10px 4px;
      padding: 0 0 0 14px;
      background: transparent;
      border-left: 2px solid var(--sitenav-accent);
      border-radius: 0;
      box-shadow: none;
      opacity: 1;
      visibility: visible;
      transform: none;
      transition: none;
    }

    .sitenav__sub::before { display: none; }

    .sitenav__item.is-open > .sitenav__sub {
      display: block;
      transform: none;
    }

    .sitenav .sitenav__sub a {
      padding: 12px 8px;
      white-space: normal;
    }
  }
SITENAVCSS;

			$js = <<<'SITENAVJS'
(function () {
  if (window.siteNavReady) return;
  window.siteNavReady = true;

  var mq = window.matchMedia('(max-width: 900px)');

  function setSub(li, open) {
    li.classList.toggle('is-open', open);
    var b = li.querySelector('.sitenav__sub-toggle');
    if (b) b.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  function closeSubs(nav, except) {
    [].forEach.call(nav.querySelectorAll('.has-sub'), function (li) {
      if (li !== except) setSub(li, false);
    });
  }

  // The phone panel is fixed to the screen: put it right under the hamburger
  function place(nav) {
    var t = nav.querySelector('.sitenav__toggle');
    var l = nav.querySelector('.sitenav__list');
    if (!t || !l || !mq.matches) return;
    var r = t.getBoundingClientRect();
    var w = l.offsetWidth;
    var vw = document.documentElement.clientWidth;
    var top = r.bottom + 8;
    var left = Math.max(16, Math.min(r.right - w, vw - w - 16));
    l.style.top = top + 'px';
    l.style.left = left + 'px';
    var g = l.getBoundingClientRect();   // corrects for parents that shift fixed elements
    if (Math.abs(g.top - top) > 1) l.style.top = (top - (g.top - top)) + 'px';
    if (Math.abs(g.left - left) > 1) l.style.left = (left - (g.left - left)) + 'px';
  }

  function setMenu(nav, open) {
    nav.classList.toggle('is-open', open);
    var t = nav.querySelector('.sitenav__toggle');
    if (t) t.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) place(nav); else closeSubs(nav);
  }

  function closeAll(except) {
    [].forEach.call(document.querySelectorAll('.sitenav'), function (n) {
      if (n !== except) { setMenu(n, false); closeSubs(n); }
    });
  }

  function flip(li, nav) {
    var open = !li.classList.contains('is-open');
    closeSubs(nav, li);
    setSub(li, open);
  }

  document.addEventListener('click', function (e) {
    var t = e.target;
    if (!t || !t.closest) return;

    var nav = t.closest('.sitenav');
    if (!nav) { closeAll(); return; }

    // Hamburger
    if (t.closest('.sitenav__toggle')) {
      e.preventDefault();
      var open = !nav.classList.contains('is-open');
      closeAll(nav);
      setMenu(nav, open);
      return;
    }

    // Chevron next to a parent item
    var sbtn = t.closest('.sitenav__sub-toggle');
    if (sbtn) {
      e.preventDefault();
      flip(sbtn.parentNode, nav);
      return;
    }

    var link = t.closest('a');
    if (!link) return;
    var li = link.parentNode;

    // Parent item: the text opens its page. Only a parent with no page ("#") toggles the submenu.
    if (li.classList.contains('has-sub')) {
      var href = link.getAttribute('href') || '';
      if (/^#?$/.test(href)) {
        e.preventDefault();
        flip(li, nav);
      }
      return;
    }

    // Any other link closes the menu
    setMenu(nav, false);
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeAll();
  });

  function reflow() {
    var o = document.querySelector('.sitenav.is-open');
    if (o) place(o);
  }
  window.addEventListener('scroll', reflow, { passive: true });
  window.addEventListener('resize', reflow);

  function onBreakpoint() { closeAll(); }
  if (mq.addEventListener) mq.addEventListener('change', onBreakpoint);
  else if (mq.addListener) mq.addListener(onBreakpoint);
})();
SITENAVJS;

			$css = str_replace( array( '900px', '901px' ), array( $bp . 'px', ( $bp + 1 ) . 'px' ), $css );
			$js  = str_replace( '900px', $bp . 'px', $js );

			$out .= '<style>' . $css . '</style>' . '<script>' . $js . '</script>';
		}

		$out .= '<nav class="sitenav" id="sitenav-' . (int) $count . '"' . $style_attr . ' aria-label="Main menu">'
			. '<button type="button" class="sitenav__toggle" aria-expanded="false" aria-controls="' . esc_attr( $list_id ) . '" aria-label="Toggle menu"><span class="sitenav__bars"></span></button>'
			. $menu
			. '</nav>';

		return $out;
	}

	add_shortcode( 'site_nav', 'sitenav_shortcode' );
}