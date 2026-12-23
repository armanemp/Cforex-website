<?php
/**
 * Persian-first CFOREX administration center.
 * The CFOREX control centre has a dedicated interface; a shared design layer also styles WordPress dashboard chrome.
 *
 * @package CFOREX_Core
 */
defined( 'ABSPATH' ) || exit;

class CFOREX_Admin {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		CFOREX_Product_Admin::init();
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_head', array( $this, 'manage_cforex_navigation_scroll_restoration' ), 0 );
		add_action( 'wp_ajax_cforex_load_admin_tab', array( $this, 'ajax_load_admin_tab' ) );
		add_action( 'admin_post_cforex_save_business', array( $this, 'save_business' ) );
		add_action( 'admin_post_cforex_save_admin_appearance', array( $this, 'save_admin_appearance' ) );
		add_action( 'admin_post_cforex_install_direct_usdt_gateway', array( $this, 'install_direct_usdt_gateway' ) );
		add_action( 'admin_post_cforex_sync_direct_usdt_gateway', array( $this, 'sync_direct_usdt_gateway' ) );
		add_action( 'admin_post_cforex_save_hero', array( $this, 'save_hero' ) );
		add_action( 'admin_post_cforex_save_brand', array( $this, 'save_brand' ) );
		add_action( 'admin_post_cforex_save_payments', array( $this, 'save_payments' ) );
		add_action( 'admin_post_cforex_create_bundle_product', array( $this, 'create_bundle_product' ) );
		add_action( 'admin_post_cforex_create_pages', array( $this, 'create_pages' ) );
		add_action( 'admin_post_cforex_rebuild_translations', array( $this, 'rebuild_translations' ) );
		add_action( 'admin_post_cforex_setup_recommended_languages', array( $this, 'setup_recommended_languages' ) );
		add_action( 'admin_init', array( $this, 'process_pending_language_pages' ), 1 );
	}

	public function register_menu() {
		add_menu_page(
			'مرکز مدیریت CFOREX',
			'CFOREX',
			'manage_options',
			'cforex-core',
			array( $this, 'render_page' ),
			function_exists( 'get_theme_file_path' ) && file_exists( get_theme_file_path( 'assets/images/cforex-mark.svg' ) )
				? get_theme_file_uri( 'assets/images/cforex-mark.svg' )
				: 'dashicons-chart-area',
			3
		);
	}

	/**
	 * Mark only outgoing dashboard navigations to CFOREX as manually restorable.
	 * The click happens in the source document; reset the destination after
	 * pageshow so later browser navigation keeps its native behavior.
	 */
	public function manage_cforex_navigation_scroll_restoration() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$is_cforex_screen = $screen && 'toplevel_page_cforex-core' === $screen->id;
		?>
		<script id="cforex-admin-navigation-scroll">
		(function () {
			'use strict';
			document.addEventListener('click', function (event) {
				var target = event.target instanceof Element ? event.target : event.target && event.target.parentElement;
				var link = target && target.closest('a[href]');
				if (!link || link.closest('.cforex-admin-tabs')) {
					return;
				}
				var destination;
				try {
					destination = new URL(link.href, window.location.href);
				} catch (error) {
					return;
				}
				if (destination.origin !== window.location.origin || destination.searchParams.get('page') !== 'cforex-core') {
					return;
				}
				try {
					window.history.scrollRestoration = 'manual';
				} catch (error) {}
			}, true);

			if (<?php echo $is_cforex_screen ? 'true' : 'false'; ?>) {
				// Temporary, observational diagnostics: this records layout and scroll changes
				// for 12 seconds without changing focus, scroll position or page content.
				(function () {
					if (window.__CFOREX_SCROLL_DIAGNOSTIC__) {
						return;
					}
					var events = [];
					var lastKnownNodes = new WeakMap();
					var limit = 300;
					var startedAt = window.performance && performance.now ? performance.now() : Date.now();
					var finished = false;

					function elapsed() {
						var current = window.performance && performance.now ? performance.now() : Date.now();
						return Math.round((current - startedAt) * 10) / 10;
					}

					function textSample(value) {
						return String(value || '').replace(/\s+/g, ' ').trim().slice(0, 110);
					}

					function describe(node) {
						if (!node || node.nodeType !== 1) {
							return node ? { nodeType: node.nodeType, text: textSample(node.textContent) } : null;
						}
						var className = typeof node.className === 'string'
							? node.className
							: (node.className && node.className.baseVal ? node.className.baseVal : '');
						var result = {
							tag: node.tagName.toLowerCase(),
							id: node.id || '',
							className: textSample(className),
							text: textSample(node.innerText || node.textContent)
						};
						if (node.isConnected) {
							var rect = node.getBoundingClientRect();
							var style = window.getComputedStyle(node);
							result.top = Math.round(rect.top + window.scrollY);
							result.height = Math.round(rect.height);
							result.display = style.display;
							result.visibility = style.visibility;
							result.position = style.position;
							lastKnownNodes.set(node, result);
						}
						return result;
					}

					function elementSnapshot(node) {
						if (node && node.nodeType === 1 && !node.isConnected && lastKnownNodes.has(node)) {
							var cached = lastKnownNodes.get(node);
							return Object.assign({ removed: true }, cached);
						}
						return describe(node);
					}

					function activeElementSnapshot() {
						return describe(document.activeElement);
					}

					function record(type, detail) {
						if (events.length >= limit) {
							return;
						}
						var root = document.documentElement;
						var content = document.getElementById('wpbody-content');
						events.push({
							ms: elapsed(),
							type: type,
							scrollY: Math.round(window.scrollY || window.pageYOffset || 0),
							maxScrollY: root ? Math.max(0, root.scrollHeight - window.innerHeight) : null,
							documentHeight: root ? root.scrollHeight : null,
							bodyHeight: document.body ? document.body.scrollHeight : null,
							activeElement: activeElementSnapshot(),
							wpbodyContent: content ? describe(content) : null,
							detail: detail || null
						});
					}

					function isInteresting(node) {
						if (!node || node.nodeType !== 1) {
							return false;
						}
						var identity = (node.id || '') + ' ' + (
							typeof node.className === 'string'
								? node.className
								: (node.className && node.className.baseVal ? node.className.baseVal : '')
						);
						return /notice|edd|alert|banner|toast|overlay|loader|spinner|adminbar|wpbody|wpwrap|cforex|focus|promo/i.test(identity);
					}

					function summarizeChangedNodes(nodes, target) {
						var result = [];
						Array.prototype.forEach.call(nodes || [], function (node) {
							if (node.nodeType === 1) {
								var summary = elementSnapshot(node);
								var isBodyContentChild = target && target.id === 'wpbody-content';
								if (isBodyContentChild || isInteresting(node) || (summary && summary.height > 20)) {
									result.push(summary);
								}
								if (node.querySelectorAll) {
									Array.prototype.forEach.call(
										node.querySelectorAll('.notice, .edd-notice, .components-notice, [id*="notice"], [class*="notice"], [class*="banner"], [class*="toast"]'),
										function (child) {
											if (result.length < 12) {
												result.push(elementSnapshot(child));
											}
										}
									);
								}
							} else if (node.nodeType === 3 && textSample(node.textContent)) {
								result.push({ nodeType: 3, text: textSample(node.textContent) });
							}
						});
						return result.slice(0, 15);
					}

					window.__CFOREX_SCROLL_DIAGNOSTIC__ = {
						events: events,
						startedAt: Date.now(),
						finished: false
					};
					record('diagnostic-start', {
						url: window.location.href,
						scrollRestoration: window.history.scrollRestoration,
						noticesAtStart: Array.prototype.map.call(
							document.querySelectorAll('.notice, .edd-notice, .updated, .error, .update-nag, .components-notice'),
							describe
						)
					});

					window.addEventListener('scroll', function () {
						record('window-scroll');
					}, { passive: true });
					document.addEventListener('focusin', function (event) {
						record('focusin', { target: describe(event.target) });
					}, true);
					document.addEventListener('click', function (event) {
						var target = event.target instanceof Element ? event.target : event.target && event.target.parentElement;
						var tab = target && target.closest('.cforex-admin-tabs a');
						if (tab) {
							record('cforex-tab-click', { href: tab.href, label: textSample(tab.textContent) });
						}
					}, true);
					document.addEventListener('DOMContentLoaded', function () {
						record('DOMContentLoaded', {
							notices: Array.prototype.map.call(
								document.querySelectorAll('.notice, .edd-notice, .updated, .error, .update-nag, .components-notice'),
								describe
							)
						});
					}, { once: true });
					window.addEventListener('load', function () {
						record('window-load');
					}, { once: true });
					window.addEventListener('pageshow', function (event) {
						record('pageshow', { persisted: !!event.persisted });
					});

					var mutations = new MutationObserver(function (records) {
						records.forEach(function (mutation) {
							var target = mutation.target && mutation.target.nodeType === 1 ? mutation.target : mutation.target.parentElement;
							var targetId = target && target.id ? target.id : '';
							var targetClass = target && typeof target.className === 'string' ? target.className : '';
							var isMainContent = targetId === 'wpbody-content' || targetId === 'wpwrap' || target === document.body;
							var isRelevantTarget = isMainContent || isInteresting(target);
							if (mutation.type === 'childList') {
								var added = summarizeChangedNodes(mutation.addedNodes, target);
								var removed = summarizeChangedNodes(mutation.removedNodes, target);
								if (isRelevantTarget || added.length || removed.length) {
									record('dom-childList', {
										target: describe(target),
										added: added,
										removed: removed
									});
								}
							} else if (isRelevantTarget || isInteresting(target)) {
								record('dom-attribute', {
									target: describe(target),
									attribute: mutation.attributeName
								});
							}
						});
					});
					if (document.documentElement) {
						mutations.observe(document.documentElement, {
							subtree: true,
							childList: true,
							attributes: true,
							attributeFilter: ['class', 'style', 'hidden']
						});
					}

					var layoutShifts = null;
					if (window.PerformanceObserver) {
						try {
							layoutShifts = new PerformanceObserver(function (list) {
								list.getEntries().forEach(function (entry) {
									var sources = Array.prototype.map.call(entry.sources || [], function (source) {
										return {
											node: describe(source.node),
											previousRect: source.previousRect,
											currentRect: source.currentRect
										};
									});
									record('layout-shift', {
										value: Math.round(entry.value * 10000) / 10000,
										hadRecentInput: !!entry.hadRecentInput,
										sources: sources
									});
								});
							});
							layoutShifts.observe({ type: 'layout-shift', buffered: true });
						} catch (error) {
							record('layout-shift-observer-unavailable', { message: String(error) });
						}
					}

					window.setTimeout(function () {
						if (finished) {
							return;
						}
						finished = true;
						window.__CFOREX_SCROLL_DIAGNOSTIC__.finished = true;
						record('diagnostic-finished');
						if (mutations) {
							mutations.disconnect();
						}
						if (layoutShifts) {
							layoutShifts.disconnect();
						}
						if (window.console && console.groupCollapsed) {
							console.groupCollapsed('[CFOREX] Scroll diagnostics (12 seconds, observation only)');
							console.table(events.map(function (item) {
								return {
									ms: item.ms,
									type: item.type,
									scrollY: item.scrollY,
									maxScrollY: item.maxScrollY,
									height: item.documentHeight,
									active: item.activeElement ? item.activeElement.tag + '#' + item.activeElement.id + '.' + item.activeElement.className : ''
								};
							}));
							console.log('Full event details:', events);
							console.groupEnd();
						}
					}, 12000);
				})();
				// WordPress common.js automatically focuses .wp-initial-focus on
				// document ready. Remove that one-shot directive before its ready
				// handler runs; focus on an off-screen control otherwise scrolls
				// the whole dashboard during the first paint.
				var clearInitialFocus = function () {
					document.querySelectorAll('.wp-initial-focus').forEach(function (element) {
						element.classList.remove('wp-initial-focus');
					});
				};
				if (document.readyState === 'loading') {
					document.addEventListener('DOMContentLoaded', clearInitialFocus, { once: true });
				} else {
					clearInitialFocus();
				}

				window.addEventListener('pageshow', function () {
					try {
						window.history.scrollRestoration = 'auto';
					} catch (error) {}
				}, { once: true });
			}
		})();
		</script>
		<?php
	}


	public function enqueue_assets( $hook ) {
		$appearance = get_option( 'cforex_admin_appearance', 'cforex' );
		$use_cforex_theme = ! in_array( $appearance, array( 'wordpress', 'cforex' ), true ) || 'cforex' === $appearance;

		// The native option leaves WordPress core and plugin screens completely untouched.
		if ( $use_cforex_theme ) {
			$global_css_path = CFOREX_CORE_PATH . 'assets/css/admin-global.css';
			$global_css_version = file_exists( $global_css_path ) ? (string) filemtime( $global_css_path ) : CFOREX_CORE_VERSION;
			wp_enqueue_style( 'cforex-core-admin-global', CFOREX_CORE_URL . 'assets/css/admin-global.css', array(), $global_css_version );
		} else {
			$native_css_path = CFOREX_CORE_PATH . 'assets/css/admin-native.css';
			$native_css_version = file_exists( $native_css_path ) ? (string) filemtime( $native_css_path ) : CFOREX_CORE_VERSION;
			wp_enqueue_style( 'cforex-core-admin-native', CFOREX_CORE_URL . 'assets/css/admin-native.css', array(), $native_css_version );
		}

		if ( 'toplevel_page_cforex-core' !== $hook ) {
			return;
		}

		if ( $use_cforex_theme ) {
			$admin_css_path = CFOREX_CORE_PATH . 'assets/css/admin.css';
			$admin_css_version = file_exists( $admin_css_path ) ? (string) filemtime( $admin_css_path ) : CFOREX_CORE_VERSION;
			wp_enqueue_style( 'cforex-core-admin', CFOREX_CORE_URL . 'assets/css/admin.css', array( 'cforex-core-admin-global' ), $admin_css_version );
		}
		wp_enqueue_script( 'cforex-core-admin', CFOREX_CORE_URL . 'assets/js/admin.js', array(), CFOREX_CORE_VERSION, true );
		wp_localize_script(
			'cforex-core-admin',
			'cforexAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'cforex_load_admin_tab' ),
			)
		);

		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
		if ( in_array( $tab, array( 'hero', 'brand', 'payments' ), true ) ) {
			wp_enqueue_media();
		}
	}

	private function redirect( $tab, $notice ) {
		$url = add_query_arg(
			array(
				'page'          => 'cforex-core',
				'tab'           => $tab,
				'cforex_notice' => sanitize_key( $notice ),
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	public function create_pages() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_create_pages' );
		$result = CFOREX_Site_Setup::create_pages();
		$this->redirect( 'content', ! empty( $result['reason'] ) ? 'pages-no-localized-default' : 'pages-created' );
	}

	/** Rebuild managed non-English pages from the English baseline. */
	public function rebuild_translations() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_rebuild_translations' );
		$result = CFOREX_Site_Setup::rebuild_translations_from_english();
		set_transient( 'cforex_translation_rebuild_stats', is_array( $result ) ? $result : array( 'reason' => 'unknown-error' ), 10 * MINUTE_IN_SECONDS );
		$this->redirect( 'content', ! empty( $result['reason'] ) ? 'translations-rebuild-failed' : 'translations-rebuilt' );
	}

	/** Add the optional starter language set to Polylang; Polylang remains the source of truth. */
	public function setup_recommended_languages() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_setup_recommended_languages' );

		if ( ! function_exists( 'pll_languages_list' ) || ! function_exists( 'rest_do_request' ) || ! class_exists( 'WP_REST_Request' ) ) {
			$this->redirect( 'languages', 'languages-polylang-missing' );
		}

		$server = rest_get_server();
		$routes = $server ? $server->get_routes() : array();
		if ( empty( $routes['/pll/v1/languages'] ) ) {
			$this->redirect( 'languages', 'languages-api-unavailable' );
		}

		$existing = pll_languages_list( array( 'fields' => 'slug' ) );
		$existing = is_array( $existing ) ? array_map( 'sanitize_key', $existing ) : array();
		$added    = 0;
		$failed   = 0;
		foreach ( self::recommended_languages() as $language ) {
			if ( in_array( $language['slug'], $existing, true ) ) {
				continue;
			}
			$request = new WP_REST_Request( 'POST', '/pll/v1/languages' );
			$request->set_body_params( $language );
			$response = rest_do_request( $request );
			if ( is_wp_error( $response ) || ! is_object( $response ) || ! method_exists( $response, 'get_status' ) || $response->get_status() < 200 || $response->get_status() >= 300 ) {
				$failed++;
				continue;
			}
			$existing[] = $language['slug'];
			$added++;
		}

		// Let the next admin request reload Polylang's language model before
		// creating pages and saving translation groups.
		update_option( 'cforex_core_pending_polylang_page_sync', 1, false );
		set_transient( 'cforex_languages_setup_stats', array( 'added' => $added, 'failed' => $failed ), 5 * MINUTE_IN_SECONDS );
		$this->redirect( 'languages', $failed ? 'languages-failed' : 'languages-created' );
	}

	/** Create CFOREX pages only after Polylang has reloaded its saved language list. */
	public function process_pending_language_pages() {
		if ( ! current_user_can( 'manage_options' ) || ! get_option( 'cforex_core_pending_polylang_page_sync' ) ) {
			return;
		}
		if ( ! function_exists( 'pll_languages_list' ) || ! class_exists( 'CFOREX_Site_Setup' ) ) {
			return;
		}

		$result = CFOREX_Site_Setup::create_pages();
		if ( ! is_array( $result ) || empty( $result['polylang'] ) ) {
			return;
		}

		delete_option( 'cforex_core_pending_polylang_page_sync' );
		$stats = get_transient( 'cforex_languages_setup_stats' );
		$stats = is_array( $stats ) ? $stats : array();
		$stats['pages_created'] = isset( $result['created'] ) ? absint( $result['created'] ) : 0;
		$stats['pages_existing'] = isset( $result['existing'] ) ? absint( $result['existing'] ) : 0;
		$stats['drafts'] = isset( $result['drafts'] ) ? absint( $result['drafts'] ) : 0;
		$stats['languages'] = isset( $result['languages'] ) && is_array( $result['languages'] ) ? $result['languages'] : array();
		set_transient( 'cforex_languages_setup_stats', $stats, 5 * MINUTE_IN_SECONDS );
	}

	public function save_business() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_save_business' );
		$settings = cforex_core_get_settings();
		$settings['business_name']       = isset( $_POST['business_name'] ) ? sanitize_text_field( wp_unslash( $_POST['business_name'] ) ) : '';
		$settings['legal_name']          = isset( $_POST['legal_name'] ) ? sanitize_text_field( wp_unslash( $_POST['legal_name'] ) ) : '';
		$settings['support_email']       = isset( $_POST['support_email'] ) ? sanitize_email( wp_unslash( $_POST['support_email'] ) ) : '';
		$youtube_url = isset( $_POST['youtube_url'] ) ? esc_url_raw( wp_unslash( $_POST['youtube_url'] ) ) : '';
		$youtube_host = strtolower( (string) wp_parse_url( $youtube_url, PHP_URL_HOST ) );
		$settings['youtube_url'] = in_array( $youtube_host, array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be' ), true ) ? $youtube_url : 'https://www.youtube.com/results?search_query=CFOREX+Atlas';
		$settings['registered_address']  = isset( $_POST['registered_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['registered_address'] ) ) : '';
		$settings['business_country']    = isset( $_POST['business_country'] ) ? sanitize_text_field( wp_unslash( $_POST['business_country'] ) ) : '';
		$settings['registration_number'] = isset( $_POST['registration_number'] ) ? sanitize_text_field( wp_unslash( $_POST['registration_number'] ) ) : '';
		$settings['vat_number']          = isset( $_POST['vat_number'] ) ? sanitize_text_field( wp_unslash( $_POST['vat_number'] ) ) : '';
		update_option( 'cforex_core_settings', $settings, true );
		$this->redirect( 'business', 'business-saved' );
	}

	/** Persist the selected WordPress administration appearance globally. */
	public function save_admin_appearance() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_save_admin_appearance' );
		$appearance = isset( $_POST['admin_appearance'] ) ? sanitize_key( wp_unslash( $_POST['admin_appearance'] ) ) : 'cforex';
		if ( ! in_array( $appearance, array( 'wordpress', 'cforex' ), true ) ) {
			$appearance = 'cforex';
		}
		update_option( 'cforex_admin_appearance', $appearance, false );
		$this->redirect( 'appearance', 'admin-appearance-saved' );
	}

	/** Copy the bundled gateway into the active WordPress plugin directory, then activate it. */
	public function install_direct_usdt_gateway() {
		if ( ! current_user_can( 'activate_plugins' ) || ! current_user_can( 'install_plugins' ) || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to install or activate plugins.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_install_direct_usdt_gateway' );
		if ( ! function_exists( 'edd_get_currency' ) ) {
			$this->redirect( 'setup', 'gateway-edd-required' );
		}
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$plugin_file = 'direct-usdt-gateway/direct-usdt-gateway.php';
		$target_dir = trailingslashit( WP_PLUGIN_DIR ) . 'direct-usdt-gateway';
		$target_file = trailingslashit( $target_dir ) . 'direct-usdt-gateway.php';
		if ( ! is_file( $target_file ) ) {
			if ( file_exists( $target_dir ) ) {
				$this->redirect( 'setup', 'gateway-plugin-directory-conflict' );
			}
			$source_dir = $this->direct_usdt_source_dir();
			if ( ! $source_dir ) {
				$this->redirect( 'setup', 'gateway-plugin-source-missing' );
			}
			if ( ! is_dir( WP_PLUGIN_DIR ) || ! is_writable( WP_PLUGIN_DIR ) ) {
				$this->redirect( 'setup', 'gateway-plugin-directory-not-writable' );
			}
			require_once ABSPATH . 'wp-admin/includes/file.php';
			$copied = copy_dir( $source_dir, $target_dir );
			if ( is_wp_error( $copied ) ) {
				set_transient( 'cforex_gateway_install_error', $copied->get_error_message(), MINUTE_IN_SECONDS );
				$this->redirect( 'setup', 'gateway-install-failed' );
			}
			if ( ! is_file( $target_file ) ) {
				$this->redirect( 'setup', 'gateway-install-failed' );
			}
		}
		wp_clean_plugins_cache( true );
		$plugins = get_plugins();
		if ( ! isset( $plugins[ $plugin_file ] ) ) {
			$this->redirect( 'setup', 'gateway-plugin-unrecognized' );
		}
		if ( function_exists( 'is_plugin_active' ) && is_plugin_active( $plugin_file ) ) {
			$this->redirect( 'setup', 'gateway-activated' );
		}
		$activation = activate_plugin( $plugin_file );
		if ( is_wp_error( $activation ) ) {
			set_transient( 'cforex_gateway_activation_error', $activation->get_error_message(), MINUTE_IN_SECONDS );
			$this->redirect( 'setup', 'gateway-activation-failed' );
		}
		$this->redirect( 'setup', 'gateway-activated' );
	}

	/** Synchronize a copied gateway installation with the newer repository source. */
	public function sync_direct_usdt_gateway() {
		if ( ! current_user_can( 'activate_plugins' ) || ! current_user_can( 'install_plugins' ) || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to install or activate plugins.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_sync_direct_usdt_gateway' );
		if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$source_dir = $this->direct_usdt_source_dir();
		$plugin_file = 'direct-usdt-gateway/direct-usdt-gateway.php';
		$target_dir = trailingslashit( WP_PLUGIN_DIR ) . 'direct-usdt-gateway';
		$target_file = trailingslashit( $target_dir ) . 'direct-usdt-gateway.php';
		if ( ! $source_dir || ! is_file( trailingslashit( $source_dir ) . 'direct-usdt-gateway.php' ) ) {
			$this->redirect( 'setup', 'gateway-plugin-source-missing' );
		}
		if ( ! is_file( $target_file ) ) {
			$this->redirect( 'setup', 'gateway-plugin-missing' );
		}
		$source_real_path = realpath( $source_dir );
		$target_real_path = realpath( $target_dir );
		if ( $source_real_path && $target_real_path && $source_real_path === $target_real_path ) {
			$this->redirect( 'setup', 'gateway-sync-already-linked' );
		}
		if ( is_link( $target_dir ) ) {
			$this->redirect( 'setup', 'gateway-sync-link-blocked' );
		}
		if ( ! is_dir( $target_dir ) || ! is_writable( $target_dir ) ) {
			$this->redirect( 'setup', 'gateway-sync-directory-not-writable' );
		}
		$plugins = get_plugins();
		if ( ! isset( $plugins[ $plugin_file ] ) ) {
			$this->redirect( 'setup', 'gateway-plugin-unrecognized' );
		}
		$source_data = get_plugin_data( trailingslashit( $source_dir ) . 'direct-usdt-gateway.php', false, false );
		$source_version = isset( $source_data['Version'] ) ? (string) $source_data['Version'] : '';
		$installed_version = isset( $plugins[ $plugin_file ]['Version'] ) ? (string) $plugins[ $plugin_file ]['Version'] : '';
		if ( ! $source_version || ! $installed_version || ! version_compare( $source_version, $installed_version, '>' ) ) {
			$this->redirect( 'setup', 'gateway-sync-current' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$copied = copy_dir( $source_dir, $target_dir );
		if ( is_wp_error( $copied ) ) {
			set_transient( 'cforex_gateway_sync_error', $copied->get_error_message(), MINUTE_IN_SECONDS );
			$this->redirect( 'setup', 'gateway-sync-failed' );
		}
		wp_clean_plugins_cache( true );
		$updated_plugins = get_plugins();
		$updated_version = isset( $updated_plugins[ $plugin_file ]['Version'] ) ? (string) $updated_plugins[ $plugin_file ]['Version'] : '';
		if ( $updated_version !== $source_version ) {
			set_transient( 'cforex_gateway_sync_error', 'The installed gateway version did not match the repository version after copying.', MINUTE_IN_SECONDS );
			$this->redirect( 'setup', 'gateway-sync-failed' );
		}
		$this->redirect( 'setup', 'gateway-synced' );
	}

	/** Save the homepage hero visual mode and optional image from the WordPress Media Library. */
	public function save_hero() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_save_hero' );
		$settings = cforex_core_get_settings();
		$mode = isset( $_POST['hero_visual_mode'] ) ? sanitize_key( wp_unslash( $_POST['hero_visual_mode'] ) ) : 'image';
		$settings['hero_visual_mode'] = in_array( $mode, array( 'image', 'chart' ), true ) ? $mode : 'image';
		$image_id = isset( $_POST['hero_visual_image_id'] ) ? absint( wp_unslash( $_POST['hero_visual_image_id'] ) ) : 0;
		$settings['hero_visual_image_id'] = $image_id && wp_attachment_is_image( $image_id ) ? $image_id : 0;
		update_option( 'cforex_core_settings', $settings, true );
		$this->redirect( 'hero', 'hero-saved' );
	}

	/**
	 * Create an unpublished EDD product draft without a customer price or file.
	 *
	 * Product data is intentionally left incomplete until the release archive is final.
	 * The draft cannot enter checkout; payment activation is separately gated.
	 */
	public function create_bundle_product() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}

		check_admin_referer( 'cforex_create_bundle_product' );

		if ( ! function_exists( 'edd_get_currency' ) || ! post_type_exists( 'download' ) ) {
			$this->redirect( 'payments', 'edd-missing' );
		}

		$settings = cforex_core_get_settings();
		$existing_id = absint( $settings['download_id'] );

		if ( $existing_id && 'download' === get_post_type( $existing_id ) ) {
			$this->redirect( 'payments', 'bundle-exists' );
		}

		$download_id = wp_insert_post(
			array(
				'post_type'    => 'download',
				'post_status'  => 'draft',
				'post_title'   => 'CFOREX Atlas',
				'post_name'    => 'cforex-atlas-mt5-suite',
				'post_excerpt' => 'Four independent MetaTrader 5 tools in one permanent-access bundle.',
				'post_content' => 'Market Signals, Smart Zones and Candle Timer indicators, plus the Position Manager M1 EA for MetaTrader 5. One-time purchase with permanent access to the purchased release.',
			),
			true
		);

		if ( is_wp_error( $download_id ) || ! $download_id ) {
			$this->redirect( 'payments', 'bundle-create-failed' );
		}

		update_post_meta( $download_id, 'edd_price', CFOREX_Product_Admin::DEFAULT_PRICE );
		update_post_meta( $download_id, '_variable_pricing', '0' );
		delete_post_meta( $download_id, 'edd_variable_prices' );
		delete_post_meta( $download_id, '_edd_price_options_mode' );
		update_post_meta( $download_id, 'edd_download_files', array() );
		update_post_meta( $download_id, '_edd_hide_purchase_link', '1' );

		if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_default_language' ) ) {
			$language = pll_default_language( 'slug' );
			if ( $language ) {
				pll_set_post_language( absint( $download_id ), $language );
			}
		}

		$settings['download_id'] = absint( $download_id );
		$settings['payment_enabled'] = 0;
		update_option( 'cforex_core_settings', $settings, true );

		$this->redirect( 'payments', 'bundle-created' );
	}

	/** Save one square brand mark and synchronize the WordPress site-icon setting. */
	public function save_brand() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		}
		check_admin_referer( 'cforex_save_brand' );

		$logo_id = isset( $_POST['brand_logo_id'] ) ? absint( wp_unslash( $_POST['brand_logo_id'] ) ) : 0;
		if ( $logo_id ) {
			if ( ! wp_attachment_is_image( $logo_id ) ) {
				$this->redirect( 'brand', 'brand-invalid' );
			}
			$metadata = wp_get_attachment_metadata( $logo_id );
			$width = is_array( $metadata ) && isset( $metadata['width'] ) ? absint( $metadata['width'] ) : 0;
			$height = is_array( $metadata ) && isset( $metadata['height'] ) ? absint( $metadata['height'] ) : 0;
			if ( $width < 512 || $height < 512 || abs( $width - $height ) > 8 ) {
				$this->redirect( 'brand', 'brand-invalid' );
			}
		}

		$settings = cforex_core_get_settings();
		$settings['brand_logo_id'] = $logo_id;
		update_option( 'cforex_core_settings', $settings, true );
		update_option( 'site_icon', $logo_id, false );
		wp_cache_delete( 'site_icon', 'options' );

		$this->redirect( 'brand', 'brand-saved' );
	}

	public function save_payments() {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'You are not allowed to manage CFOREX settings.', 'cforex-core' ) );
		check_admin_referer( 'cforex_save_payments' );
		$settings = cforex_core_get_settings();
		$settings['download_id'] = isset( $_POST['download_id'] ) ? absint( wp_unslash( $_POST['download_id'] ) ) : 0;
		$requested_enabled = isset( $_POST['payment_enabled'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['payment_enabled'] ) );
		$settings['payment_enabled'] = 0;
		update_option( 'cforex_core_settings', $settings, true );
		$notice = 'payments-saved';
		if ( $requested_enabled && '' === cforex_core_gateway_readiness() ) {
			$settings['payment_enabled'] = 1;
			update_option( 'cforex_core_settings', $settings, true );
		} elseif ( $requested_enabled ) {
			$notice = 'payment-blocked';
		}
		$this->redirect( 'payments', $notice );
	}

	private function notice() {
		if ( empty( $_GET['cforex_notice'] ) ) {
			return;
		}
		$notice = sanitize_key( wp_unslash( $_GET['cforex_notice'] ) );
		$messages = array(
			'pages-created'             => 'ساختار ۱۱ صفحهٔ اصلی بررسی شد. صفحه‌های موجود و محتوای ویرایش‌شده حفظ شدند و فقط موارد لازم ایجاد شدند.',
			'translations-rebuilt'      => 'بازسازی کامل صفحات غیرانگلیسی انجام شد. صفحات انگلیسی حفظ شدند و نسخه‌های قبلی پیش از حذف در پشتیبان داخلی ذخیره شدند.',
			'translations-rebuild-failed'=> 'بازسازی انجام نشد یا پیش از حذف متوقف شد. جزئیات و علت را در پیام وضعیت بررسی کنید؛ در صورت خطا پس از حذف، پشتیبان داخلی حفظ شده است.',
			'bundle-created'            => 'پیش‌نویس محصول CFOREX Atlas ساخته شد؛ قیمت پیشنهادی ۱۳۹ دلار در آن ثبت شده و می‌توانی همه جزئیات را از همین بخش مدیریت کنی. محصول هنوز منتشر نشده و فایلی ندارد.',
			'product-saved'              => 'تنظیمات محصول CFOREX Atlas ذخیره شد. وضعیت پرداخت تغییر نکرده و محصول فقط در صورت انتخاب صریح تو منتشر می‌شود.',
			'product-invalid'            => 'نام محصول و قیمت مثبت معتبر لازم است. قیمت را با نقطه اعشار و حداکثر دو رقم اعشار وارد کن.',
			'product-invalid-file'       => 'فایل انتخابی معتبر نیست. فقط یک ZIP با نشانی HTTP یا HTTPS مجاز است.',
			'product-currency-required'  => 'واحد پول EDD باید USD باشد تا مبلغ ثبت‌شده واقعاً دلار محسوب شود.',
			'product-publish-needs-file' => 'برای انتشار محصول، ابتدا دقیقاً یک ZIP نهایی انتخاب کن. محصول در وضعیت فعلی منتشر نشد.',
			'product-save-failed'        => 'ذخیره اطلاعات محصول در وردپرس ناموفق بود. گزارش خطای وردپرس را بررسی کن.',
			'bundle-exists'             => 'محصول CFOREX Atlas از قبل ثبت شده است؛ از لینک ویرایش محصول استفاده کن.',
			'bundle-create-failed'      => 'ساخت محصول در EDD ناموفق بود. دسترسی‌ها و گزارش خطای وردپرس را بررسی کن.',
			'edd-missing'               => 'ابتدا Easy Digital Downloads را نصب و فعال کن.',
			'business-saved'            => 'اطلاعات کسب‌وکار ذخیره شد.',
			'hero-saved'                => 'تنظیمات نمای هرو ذخیره شد.',
			'brand-saved'               => 'نشان برند ذخیره شد؛ همان تصویر در لوگوی سایت و آیکن مرورگر استفاده می‌شود.',
			'brand-invalid'             => 'تصویر معتبر نیست. یک تصویر مربعی با حداقل ابعاد ۵۱۲ در ۵۱۲ پیکسل انتخاب کن.',
			'payments-saved'            => 'تنظیمات فروش و پرداخت ذخیره شد. وضعیت درگاه را در همین صفحه بررسی کنید.',
			'payment-blocked'           => 'تنظیمات ذخیره شد، اما درگاه به دلیل تکمیل‌نبودن پیش‌نیازهای فنی فعال نشد.',
			'languages-created'         => 'زبان‌های پیشنهادی در Polylang ثبت شدند؛ صفحه فقط برای زبان‌هایی ساخته می‌شود که متن ترجمه‌شدهٔ واقعی در CFOREX دارند.',
			'languages-failed'          => 'بخشی از زبان‌ها اضافه نشدند. نسخه Polylang و دسترسی REST API را بررسی کن.',
			'languages-api-unavailable' => 'برای افزودن خودکار زبان‌ها، نسخه Polylang 3.7 یا بالاتر لازم است.',
			'languages-polylang-missing'=> 'ابتدا Polylang را نصب و فعال کن.',
			'pages-no-localized-default' => 'زبان پیش‌فرض Polylang هنوز متن ترجمه‌شدهٔ آماده در CFOREX ندارد. زبان پیش‌فرض را روی fa، en یا de بگذار یا ابتدا محتوای واقعی آن زبان را اضافه کن.',
			'admin-appearance-saved' => 'پوستهٔ پیشخوان ذخیره شد و از این پس در تمام صفحات مدیریت اعمال می‌شود.',
			'gateway-activated' => 'افزونه Direct USDT Gateway با موفقیت در پوشهٔ فعال وردپرس نصب و فعال شد. برای پیکربندی شبکه‌ها وارد تنظیمات همان افزونه شو.',
			'gateway-synced' => 'فایل‌های درگاه با نسخهٔ مخزن همگام شدند. تنظیمات، جدول‌های پایگاه داده و اطلاعات سفارش‌ها حفظ شده‌اند.',
			'gateway-sync-current' => 'نسخهٔ نصب‌شده با نسخهٔ مخزن یکسان یا جدیدتر است؛ نیازی به همگام‌سازی نیست.',
			'gateway-sync-already-linked' => 'درگاه مستقیماً از طریق Junction از مخزن اجرا می‌شود؛ با Git Pull فایل‌ها به‌روز می‌شوند و نیازی به کپی نیست.',
			'gateway-sync-failed' => 'همگام‌سازی فایل‌های نصب‌شدهٔ درگاه کامل نشد.',
			'gateway-sync-link-blocked' => 'پوشهٔ نصب به مسیر دیگری لینک شده است؛ برای جلوگیری از بازنویسی مسیر، همگام‌سازی متوقف شد.',
			'gateway-sync-directory-not-writable' => 'پوشهٔ نصب درگاه قابل نوشتن نیست. دسترسی پوشهٔ wp-content/plugins/direct-usdt-gateway را بررسی کن.',
			'gateway-activation-failed' => 'فعال‌سازی Direct USDT Gateway ناموفق بود.',
			'gateway-install-failed' => 'کپی افزونه به پوشهٔ فعال وردپرس کامل نشد.',
			'gateway-plugin-directory-conflict' => 'پوشهٔ direct-usdt-gateway در محل نصب وجود دارد اما فایل اصلی افزونه در آن نیست؛ برای جلوگیری از بازنویسی، نصب متوقف شد.',
			'gateway-plugin-source-missing' => 'فایل افزونه در کنار CFOREX Core پیدا نشد. ابتدا مخزن کامل را همگام کن یا Junction افزونهٔ درگاه را طبق راهنمای نصب بساز.',
			'gateway-plugin-directory-not-writable' => 'PHP اجازهٔ نوشتن در پوشهٔ فعال افزونه‌های وردپرس را ندارد. دسترسی پوشهٔ wp-content/plugins را اصلاح کن.',
			'gateway-plugin-missing' => 'فایل اصلی افزونه در پوشهٔ افزونه‌های همین نصب وردپرس پیدا نشد. مخزن کد با مسیر نصب وردپرس یکسان نیست یا فایل‌ها هنوز به محل نصب کپی نشده‌اند.',
			'gateway-plugin-unrecognized' => 'فایل افزونه وجود دارد، اما اسکن‌گر رسمی وردپرس آن را به‌عنوان افزونه شناسایی نکرد. کش افزونه‌ها را بررسی و پوشه را با ساختار صحیح دوباره همگام کن.',
			'gateway-edd-required' => 'ابتدا Easy Digital Downloads را نصب و فعال کن؛ افزونه درگاه به EDD وابسته است.' ,
		);
		if ( ! isset( $messages[ $notice ] ) ) {
			return;
		}
		if ( 'gateway-install-failed' === $notice ) {
			$install_error = get_transient( 'cforex_gateway_install_error' );
			if ( $install_error ) {
				$messages[ $notice ] .= ' جزئیات: ' . sanitize_text_field( wp_strip_all_tags( $install_error ) );
				delete_transient( 'cforex_gateway_install_error' );
			}
		}
		if ( 'gateway-activation-failed' === $notice ) {
			$activation_error = get_transient( 'cforex_gateway_activation_error' );
			if ( $activation_error ) {
				$messages[ $notice ] .= ' جزئیات: ' . sanitize_text_field( wp_strip_all_tags( $activation_error ) );
				delete_transient( 'cforex_gateway_activation_error' );
			}
		}
		if ( 'gateway-sync-failed' === $notice ) {
			$sync_error = get_transient( 'cforex_gateway_sync_error' );
			if ( $sync_error ) {
				$messages[ $notice ] .= ' جزئیات: ' . sanitize_text_field( wp_strip_all_tags( $sync_error ) );
				delete_transient( 'cforex_gateway_sync_error' );
			}
		}

		$notice_type = in_array( $notice, array( 'gateway-install-failed', 'gateway-plugin-directory-conflict', 'gateway-plugin-source-missing', 'gateway-plugin-directory-not-writable', 'gateway-activation-failed', 'gateway-plugin-missing', 'gateway-plugin-unrecognized', 'gateway-edd-required', 'gateway-sync-failed', 'gateway-sync-link-blocked', 'gateway-sync-directory-not-writable', 'payment-blocked', 'bundle-create-failed', 'edd-missing', 'product-invalid', 'product-invalid-file', 'product-currency-required', 'product-publish-needs-file', 'product-save-failed', 'languages-failed', 'languages-api-unavailable', 'languages-polylang-missing', 'pages-no-localized-default', 'translations-rebuild-failed' ), true ) ? 'warning' : 'success';
		if ( 'translations-rebuilt' === $notice || 'translations-rebuild-failed' === $notice ) {
			$stats = get_transient( 'cforex_translation_rebuild_stats' );
			if ( is_array( $stats ) ) {
				if ( ! empty( $stats['deleted'] ) ) {
					$messages[ $notice ] .= ' تعداد صفحات حذف‌شده: ' . absint( $stats['deleted'] ) . '.';
				}
				if ( ! empty( $stats['created'] ) ) {
					$messages[ $notice ] .= ' تعداد صفحات تازه‌ساخته‌شده: ' . absint( $stats['created'] ) . '.';
				}
				if ( ! empty( $stats['backup'] ) ) {
					$messages[ $notice ] .= ' نام پشتیبان: ' . sanitize_text_field( $stats['backup'] ) . '.';
				}
				if ( ! empty( $stats['reason'] ) ) {
					$reason_labels = array(
						'polylang-api-unavailable' => 'توابع لازم Polylang در دسترس نیستند.',
						'english-language-not-configured' => 'زبان en در Polylang ثبت نشده است.',
						'missing-localized-copy' => 'برای همه زبان‌های فعال، ترجمه محتوای هر ۱۱ صفحه آماده نیست.',
						'english-source-page-missing' => 'یکی از صفحات مرجع انگلیسی پیدا نشد یا مدیریت‌شده نیست.',
						'english-source-language-mismatch' => 'زبان یکی از صفحات مرجع انگلیسی در Polylang اشتباه است.',
						'unclassified-managed-pages' => 'بعضی صفحات مدیریت‌شده زبان مشخصی در Polylang ندارند.',
						'duplicate-english-managed-page' => 'صفحه انگلیسی مدیریت‌شده اضافی وجود دارد و باید بررسی شود.',
						'unmanaged-polylang-translation' => 'در گروه ترجمه یک صفحه دستی خارج از CFOREX وجود دارد؛ برای محافظت از آن عملیات متوقف شد.',
						'unmanaged-page-slug-conflict' => 'یک صفحه دستی با نشانی ترجمه موردنیاز تداخل دارد.',
						'backup-save-failed' => 'ذخیره پشتیبان پیش از حذف ناموفق بود؛ هیچ صفحه‌ای حذف نشد.',
						'delete-failed' => 'حذف کامل ترجمه‌های قبلی انجام نشد؛ پشتیبان داخلی محفوظ است. شناسه‌های ناموفق را بررسی کن.',
						'rebuild-create-failed' => 'صفحات قدیمی حذف شدند اما ساخت صفحات جدید کامل نشد؛ پشتیبان داخلی محفوظ است.',
				);
					$messages[ $notice ] .= ' علت: ' . ( isset( $reason_labels[ $stats['reason'] ] ) ? $reason_labels[ $stats['reason'] ] : sanitize_text_field( $stats['reason'] ) );
				}
			}
		}
		if ( 'languages-created' === $notice ) {
			$stats = get_transient( 'cforex_languages_setup_stats' );
			if ( is_array( $stats ) ) {
				$messages[ $notice ] .= ' تعداد زبان‌های جدید: ' . absint( $stats['added'] ) . '.';
				if ( ! empty( $stats['failed'] ) ) {
					$messages[ $notice ] .= ' تعداد موارد ناموفق: ' . absint( $stats['failed'] ) . '.';
				}
				delete_transient( 'cforex_languages_setup_stats' );
			}
		}
		$icon = 'warning' === $notice_type ? 'dashicons-warning' : 'dashicons-yes-alt';
		echo '<div class="cforex-notice cforex-notice--' . esc_attr( $notice_type ) . '"><span class="dashicons ' . esc_attr( $icon ) . '"></span>' . esc_html( $messages[ $notice ] ) . '</div>';
	}

	private function status_card( $label, $value, $ready, $description ) {
		?>
		<div class="cforex-status-card">
			<div class="cforex-status-card__top"><span><?php echo esc_html( $label ); ?></span><i class="<?php echo $ready ? 'is-ready' : 'is-pending'; ?>"></i></div>
			<strong><?php echo esc_html( $value ); ?></strong>
			<small><?php echo esc_html( $description ); ?></small>
		</div>
		<?php
	}

	private function section_heading( $eyebrow, $title, $description = '' ) {
		?>
		<div class="cforex-panel-heading">
			<div><span class="cforex-panel-eyebrow"><?php echo esc_html( $eyebrow ); ?></span><h2><?php echo esc_html( $title ); ?></h2>
			<?php if ( $description ) : ?><p><?php echo esc_html( $description ); ?></p><?php endif; ?></div>
		</div>
		<?php
	}

	private function tabs( $active ) {
		$tabs = array(
			'overview' => 'نمای کلی',
			'content'  => 'صفحه‌های سایت',
			'hero'     => 'نمای هرو',
			'brand'    => 'هویت بصری',
			'languages'=> 'زبان‌ها',
			'business' => 'اطلاعات کسب‌وکار',
			'payments' => 'فروش و پرداخت',
			'appearance' => 'پوسته پیشخوان',
			'setup'    => 'راهنمای راه‌اندازی',
		);
		echo '<nav class="cforex-admin-tabs" aria-label="بخش‌های مدیریت CFOREX">';
		foreach ( $tabs as $slug => $label ) {
			$url = add_query_arg( array( 'page' => 'cforex-core', 'tab' => $slug ), admin_url( 'admin.php' ) );
			echo '<a class="' . ( $active === $slug ? 'is-active' : '' ) . '" href="' . esc_url( $url ) . '"' . ( $active === $slug ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
	}

	private function install_plugin_url( $search ) {
		return add_query_arg(
			array(
				'tab'  => 'search',
				'type' => 'term',
				's'    => $search,
			),
			admin_url( 'plugin-install.php' )
		);
	}

	private function render_overview( $settings, $pages ) {
		$edd = function_exists( 'edd_get_currency' );
		$polylang = function_exists( 'pll_the_languages' );
		$theme = 'cforex' === get_stylesheet();
		$site_page_count = count( array_filter( $pages, static function( $page ) { return ! empty( $page['exists'] ); } ) );
		$business_ready = ! empty( $settings['legal_name'] ) && ! empty( $settings['registered_address'] ) && ! empty( $settings['business_country'] ) && ! empty( $settings['support_email'] );
		?>
		<section class="cforex-status-grid">
			<?php $this->status_card( 'قالب وب‌سایت', 'CFOREX Block Theme', $theme, $theme ? 'قالب اختصاصی فعال است' : 'قالب اختصاصی فعال نیست' ); ?>
			<?php $this->status_card( 'فروشگاه دیجیتال', 'Easy Digital Downloads', $edd, $edd ? 'افزونه فروشگاه فعال است' : 'برای فروش و تحویل دیجیتال نصب شود' ); ?>
			<?php $this->status_card( 'چندزبانه‌سازی سایت', 'Polylang', $polylang, $polylang ? 'مدیریت زبان‌ها فعال است' : 'برای زبان‌های سایت نصب شود' ); ?>
			<?php $this->status_card( 'صفحه‌های اصلی', $site_page_count . ' / 11', $site_page_count >= 8, 'صفحه‌های مدیریتی و محتوایی ثبت‌شده' ); ?>
			<?php $this->status_card( 'اطلاعات حقوقی', $business_ready ? 'اطلاعات ثبت شده' : 'تکمیل نشده', $business_ready, 'برای انتشار اسناد حقوقی لازم است' ); ?>
		</section>

		<div class="cforex-admin-columns">
			<section class="cforex-admin-panel">
				<?php $this->section_heading( 'شروع کار', 'راه‌اندازی ساختار CFOREX', 'صفحه‌ها، زبان‌ها و اطلاعات فروشگاه را از همین مرکز مدیریت کن.' ); ?>
				<ol class="cforex-admin-steps">
					<li class="<?php echo $site_page_count >= 8 ? 'is-done' : ''; ?>"><span>۱</span><div><b>ایجاد صفحه‌های اصلی سایت</b><small>صفحه‌های خانه و محصول، درباره ما، راهنما، پرسش‌های متداول، تماس و اسناد حقوقی.</small></div></li>
					<li class="<?php echo $edd ? 'is-done' : ''; ?>"><span>۲</span><div><b>فعال‌سازی Easy Digital Downloads</b><small>مدیریت محصول دیجیتال، سفارش‌ها، رسیدها و لینک دانلود امن.</small></div></li>
					<li class="<?php echo $polylang ? 'is-done' : ''; ?>"><span>۳</span><div><b>راه‌اندازی زبان‌های بین‌المللی</b><small>فارسی، انگلیسی، آلمانی و زبان‌های پرکاربرد بازارهای جهانی؛ زبان پیشخوان مستقل می‌ماند.</small></div></li>
					<li class="<?php echo $business_ready ? 'is-done' : ''; ?>"><span>۴</span><div><b>ثبت هویت و اطلاعات تماس کسب‌وکار</b><small>برای تکمیل صفحات حقوقی و مسیر پشتیبانی مشتریان.</small></div></li>
				</ol>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-admin-action-form">
					<input type="hidden" name="action" value="cforex_create_pages">
					<?php wp_nonce_field( 'cforex_create_pages' ); ?>
					<button type="submit" class="button button-primary">ایجاد یا تکمیل صفحه‌های سایت</button>
					<span>محتوای صفحات موجود بازنویسی یا حذف نمی‌شود.</span>
				</form>
			</section>
			<aside class="cforex-admin-side">
				<section class="cforex-admin-panel">
					<?php $this->section_heading( 'ویرایش وب‌سایت', 'مدیریت ظاهر و محتوا' ); ?>
					<div class="cforex-quick-links">
						<a href="<?php echo esc_url( admin_url( 'site-editor.php' ) ); ?>"><span class="dashicons dashicons-art"></span><span><b>ویرایشگر کامل سایت</b><small>هدر، فوتر، قالب‌ها، رنگ و تایپوگرافی</small></span><i>←</i></a>
						<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>"><span class="dashicons dashicons-admin-page"></span><span><b>مدیریت تمام صفحه‌ها</b><small>ویرایش متن، تصویر و ترتیب بخش‌ها</small></span><i>←</i></a>
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-external"></span><span><b>مشاهده وب‌سایت</b><small>بازکردن نسخه عمومی سایت</small></span><i>↗</i></a>
					</div>
				</section>
			</aside>
		</div>
		<?php
	}

	private function render_content( $pages ) {
		$labels = array(
			'home'            => 'صفحه اصلی',
			'product'         => 'بسته CFOREX / محصول',
			'about'           => 'درباره CFOREX',
			'installation'    => 'راهنمای نصب',
			'faq'             => 'سؤالات متداول',
			'contact'         => 'تماس و پشتیبانی',
			'privacy-policy'  => 'حریم خصوصی',
			'terms'           => 'شرایط و ضوابط',
			'refund-policy'   => 'بازپرداخت و انصراف',
			'risk-disclosure' => 'بیانیه ریسک',
			'imprint'         => 'اطلاعات حقوقی / Impressum',
		);
		?>
		<section class="cforex-admin-panel">
			<?php $this->section_heading( 'محتوای وب‌سایت', 'مدیریت صفحه‌ها', 'محتوای صفحات با بلوک‌های استاندارد وردپرس ساخته می‌شود و از Pages قابل ویرایش است.' ); ?>
			<div class="cforex-admin-action-form">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="cforex_create_pages">
					<?php wp_nonce_field( 'cforex_create_pages' ); ?>
					<button type="submit" class="button button-primary">بررسی و ایجاد صفحات ترجمه‌شده</button>
				</form>
				<span>برای ساخت اولیه یا تکمیل صفحه‌های مدیریت‌شده؛ این گزینه صفحه‌های موجود را حذف نمی‌کند.</span>
			</div>
			<div class="cforex-admin-action-form">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('تمام صفحات ترجمه‌شده‌ای که توسط CFOREX مدیریت می‌شوند حذف و از نو ساخته خواهند شد. صفحات انگلیسی حفظ می‌شوند. نسخه پشتیبان قبل از حذف ذخیره می‌شود. ادامه می‌دهید؟');">
					<input type="hidden" name="action" value="cforex_rebuild_translations">
					<?php wp_nonce_field( 'cforex_rebuild_translations' ); ?>
					<button type="submit" class="button button-secondary">حذف و بازسازی تمام صفحات ترجمه‌شده</button>
				</form>
				<span>فقط صفحات غیرانگلیسیِ مدیریت‌شده توسط CFOREX حذف می‌شوند. صفحات انگلیسی دست‌نخورده می‌مانند؛ پشتیبان کامل صفحات قبلی در دیتابیس نگهداری می‌شود و ترجمه‌های تازه با API رسمی Polylang به نسخه انگلیسی متصل می‌شوند.</span>
			</div>
			<div class="cforex-page-table-wrap">
				<table class="cforex-page-table">
					<thead><tr><th>صفحه</th><th>وضعیت</th><th>ویرایش</th><th>نمایش</th></tr></thead>
					<tbody>
					<?php foreach ( $labels as $key => $label ) : $page = isset( $pages[ $key ] ) ? $pages[ $key ] : array(); ?>
						<tr>
							<td><strong><?php echo esc_html( $label ); ?></strong></td>
							<td><?php if ( ! empty( $page['exists'] ) ) : ?><span class="cforex-state cforex-state--<?php echo esc_attr( $page['status'] ); ?>"><?php echo 'publish' === $page['status'] ? 'منتشر شده' : ( 'draft' === $page['status'] ? 'پیش‌نویس' : esc_html( $page['status'] ) ); ?></span><?php else : ?><span class="cforex-state cforex-state--missing">ایجاد نشده</span><?php endif; ?></td>
							<td><?php if ( ! empty( $page['url'] ) ) : ?><a href="<?php echo esc_url( $page['url'] ); ?>">ویرایش صفحه</a><?php else : ?>—<?php endif; ?></td>
							<td><?php if ( ! empty( $page['exists'] ) && 'publish' === $page['status'] ) : ?><a href="<?php echo esc_url( get_permalink( $page['id'] ) ); ?>" target="_blank" rel="noopener">مشاهده</a><?php else : ?>—<?php endif; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div class="cforex-notice cforex-notice--warning"><b>صفحه‌های حقوقی و تماس:</b> حریم خصوصی، شرایط استفاده، بازپرداخت و اطلاعات حقوقی تا تکمیل مشخصات واقعی کسب‌وکار در وضعیت پیش‌نویس می‌مانند. متن آن‌ها را در ویرایشگر بازبینی کن و پس از تکمیل منتشر کن.</div>
		</section>
		<?php
	}

	/** The complete, ordered 21-language storefront set supported by CFOREX. */
	private static function recommended_languages() {
		return array(
			array( 'name' => 'فارسی', 'slug' => 'fa', 'locale' => 'fa_IR', 'is_rtl' => true, 'flag_code' => 'ir', 'term_group' => 0, 'no_default_cat' => true ),
			array( 'name' => 'English', 'slug' => 'en', 'locale' => 'en_US', 'is_rtl' => false, 'flag_code' => 'us', 'term_group' => 1, 'no_default_cat' => true ),
			array( 'name' => 'Deutsch', 'slug' => 'de', 'locale' => 'de_DE', 'is_rtl' => false, 'flag_code' => 'de', 'term_group' => 2, 'no_default_cat' => true ),
			array( 'name' => 'Español', 'slug' => 'es', 'locale' => 'es_ES', 'is_rtl' => false, 'flag_code' => 'es', 'term_group' => 3, 'no_default_cat' => true ),
			array( 'name' => 'Français', 'slug' => 'fr', 'locale' => 'fr_FR', 'is_rtl' => false, 'flag_code' => 'fr', 'term_group' => 4, 'no_default_cat' => true ),
			array( 'name' => 'Português (Brasil)', 'slug' => 'pt', 'locale' => 'pt_BR', 'is_rtl' => false, 'flag_code' => 'br', 'term_group' => 5, 'no_default_cat' => true ),
			array( 'name' => 'العربية', 'slug' => 'ar', 'locale' => 'ar', 'is_rtl' => true, 'flag_code' => 'sa', 'term_group' => 6, 'no_default_cat' => true ),
			array( 'name' => 'Русский', 'slug' => 'ru', 'locale' => 'ru_RU', 'is_rtl' => false, 'flag_code' => 'ru', 'term_group' => 7, 'no_default_cat' => true ),
			array( 'name' => '简体中文', 'slug' => 'zh', 'locale' => 'zh_CN', 'is_rtl' => false, 'flag_code' => 'cn', 'term_group' => 8, 'no_default_cat' => true ),
			array( 'name' => '日本語', 'slug' => 'ja', 'locale' => 'ja', 'is_rtl' => false, 'flag_code' => 'jp', 'term_group' => 9, 'no_default_cat' => true ),
			array( 'name' => 'Türkçe', 'slug' => 'tr', 'locale' => 'tr_TR', 'is_rtl' => false, 'flag_code' => 'tr', 'term_group' => 10, 'no_default_cat' => true ),
			array( 'name' => 'Italiano', 'slug' => 'it', 'locale' => 'it_IT', 'is_rtl' => false, 'flag_code' => 'it', 'term_group' => 11, 'no_default_cat' => true ),
			array( 'name' => 'हिन्दी', 'slug' => 'hi', 'locale' => 'hi_IN', 'is_rtl' => false, 'flag_code' => 'in', 'term_group' => 12, 'no_default_cat' => true ),
			array( 'name' => 'Bahasa Indonesia', 'slug' => 'id', 'locale' => 'id_ID', 'is_rtl' => false, 'flag_code' => 'id', 'term_group' => 13, 'no_default_cat' => true ),
			array( 'name' => 'Nederlands', 'slug' => 'nl', 'locale' => 'nl_NL', 'is_rtl' => false, 'flag_code' => 'nl', 'term_group' => 14, 'no_default_cat' => true ),
			array( 'name' => 'Polski', 'slug' => 'pl', 'locale' => 'pl_PL', 'is_rtl' => false, 'flag_code' => 'pl', 'term_group' => 15, 'no_default_cat' => true ),
			array( 'name' => '한국어', 'slug' => 'ko', 'locale' => 'ko_KR', 'is_rtl' => false, 'flag_code' => 'kr', 'term_group' => 16, 'no_default_cat' => true ),
			array( 'name' => 'Tiếng Việt', 'slug' => 'vi', 'locale' => 'vi', 'is_rtl' => false, 'flag_code' => 'vn', 'term_group' => 17, 'no_default_cat' => true ),
			array( 'name' => 'ไทย', 'slug' => 'th', 'locale' => 'th', 'is_rtl' => false, 'flag_code' => 'th', 'term_group' => 18, 'no_default_cat' => true ),
			array( 'name' => 'Bahasa Melayu', 'slug' => 'ms', 'locale' => 'ms_MY', 'is_rtl' => false, 'flag_code' => 'my', 'term_group' => 19, 'no_default_cat' => true ),
			array( 'name' => 'Українська', 'slug' => 'uk', 'locale' => 'uk', 'is_rtl' => false, 'flag_code' => 'ua', 'term_group' => 20, 'no_default_cat' => true ),
		);
	}

	private function render_languages() {
		$active = function_exists( 'pll_languages_list' );
		$languages = $active ? pll_languages_list( array( 'fields' => 'slug' ) ) : array();
		$recommended_names = array();
		foreach ( self::recommended_languages() as $recommended_language ) {
			$recommended_names[ $recommended_language['slug'] ] = $recommended_language['name'];
		}
		?>
		<div class="cforex-admin-columns">
			<section class="cforex-admin-panel">
				<?php $this->section_heading( 'چندزبانه‌سازی بین‌المللی', 'زبان‌های وب‌سایت', 'زبان پیشخوان مدیر مستقل است؛ زبان عمومی سایت با انتخاب کاربر و موقعیت تقریبی کشور تنظیم می‌شود.' ); ?>
				<?php if ( $active ) : ?>
					<div class="cforex-language-pills"><?php foreach ( (array) $languages as $language ) : ?><span><?php echo esc_html( strtoupper( $language ) ); ?></span><?php endforeach; ?></div>
					<div class="cforex-notice cforex-notice--success">Polylang مرجع اصلی زبان‌های سایت است. فهرست بالا مستقیماً از Polylang خوانده می‌شود؛ ترتیب، نام، locale، جهت نوشتار و URL ترجمه‌ها نیز از همان افزونه گرفته می‌شود. دکمه زیر فقط مجموعه زبان‌های پیشنهادی CFOREX را در Polylang ثبت می‌کند و سپس صفحات ترجمه‌شده را با API رسمی Polylang به یکدیگر متصل می‌کند.</div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-admin-action-form">
						<input type="hidden" name="action" value="cforex_setup_recommended_languages">
						<?php wp_nonce_field( 'cforex_setup_recommended_languages' ); ?>
						<button type="submit" class="button button-primary">افزودن زبان‌های پیشنهادی به Polylang و ساخت صفحات ترجمه‌شده</button>
						<span>زبان‌ها پس از ثبت در Polylang از تنظیمات همان افزونه مدیریت می‌شوند. صفحه‌های موجود بازنویسی نمی‌شوند؛ صفحات تماس و اسناد حقوقی تا تکمیل اطلاعات واقعی پیش‌نویس می‌مانند.</span>
					</form>
				<?php else : ?>
					<div class="cforex-warning">Polylang هنوز نصب یا فعال نیست. ابتدا آن را نصب کن؛ سپس دکمه راه‌اندازی زبان‌ها را از همین بخش اجرا کن.</div>
					<a class="button button-primary" href="<?php echo esc_url( $this->install_plugin_url( 'polylang' ) ); ?>">نصب Polylang از مخزن وردپرس</a>
				<?php endif; ?>
				<h3>مجموعه زبان‌های پیشنهادی CFOREX</h3>
				<div class="cforex-language-list">
					<?php foreach ( $recommended_names as $slug => $name ) : ?>
						<div><b><?php echo esc_html( $name ); ?></b><span><?php echo esc_html( strtoupper( $slug ) ); ?><?php echo $active && in_array( $slug, (array) $languages, true ) ? ' · فعال' : ' · در انتظار افزودن'; ?></span></div>
					<?php endforeach; ?>
				</div>
			</section>
			<aside class="cforex-admin-panel">
				<?php $this->section_heading( 'تشخیص کشور و زبان', 'تنظیم تشخیص IP' ); ?>
				<p>در بازدید اول، کشور از سرآیند <code>CF-IPCountry</code> کلادفلر یا پایگاه محلی GeoIP Detection خوانده می‌شود. هیچ IP به سرویس ناشناس بیرونی ارسال نمی‌شود.</p>
				<div class="cforex-warning"><b>برای فعال‌شدن تشخیص بر پایه IP:</b><br>اگر از Cloudflare استفاده می‌کنی، در داشبورد آن بخش Rules / Transform Rules / Managed Transforms گزینه «Add visitor location headers» را فعال کن. سپس کش صفحه اصلی را طوری تنظیم کن که پاسخ تغییرمسیر بر اساس کشور بین بازدیدکنندگان مشترک نشود.</div>
				<p>در میزبانی بدون Cloudflare می‌توانی افزونه رایگان GeoIP Detection را با پایگاه محلی MaxMind GeoLite2 پیکربندی کنی؛ CFOREX به‌صورت خودکار API آن را تشخیص می‌دهد.</p>
				<div class="cforex-notice cforex-notice--success">انتخاب دستی زبان همیشه اولویت دارد و Polylang آن را در کوکی خودش نگه می‌دارد. کاربر با انتخاب زبان، دیگر بر اساس IP جابه‌جا نمی‌شود.</div>
				<div class="cforex-warning">روی XAMPP و localhost موقعیت IP عمومی بازدیدکننده مشخص نیست؛ تشخیص واقعی را پس از استقرار روی دامنه آزمایش کن.</div>
				<hr>
				<?php $this->section_heading( 'حریم مدیریت', 'زبان پیشخوان' ); ?>
				<p>فونت خوانای پیشخوان از قالب بارگذاری می‌شود. زبان پنل نیز برای هر حساب از مسیر «کاربران ← شناسنامه» قابل انتخاب است؛ انتخاب فارسی را می‌توانی مستقل از زبان سایت نگه داری.</p>
			</aside>
		</div>
		<?php
	}

	private function render_hero( $settings ) {
		$mode = isset( $settings['hero_visual_mode'] ) ? sanitize_key( $settings['hero_visual_mode'] ) : 'image';
		$mode = in_array( $mode, array( 'image', 'chart' ), true ) ? $mode : 'image';
		$image_id = isset( $settings['hero_visual_image_id'] ) ? absint( $settings['hero_visual_image_id'] ) : 0;
		$default_asset = get_theme_file_path( 'assets/images/hero-smart-patterns.webp.b64' );
		$default_encoded = is_readable( $default_asset ) ? trim( (string) file_get_contents( $default_asset ) ) : '';
		$default_image = $default_encoded && preg_match( '/^[A-Za-z0-9+\/=]+$/', $default_encoded ) ? 'data:image/webp;base64,' . $default_encoded : '';
		$image_preview = $image_id && wp_attachment_is_image( $image_id ) ? wp_get_attachment_image_url( $image_id, 'large' ) : '';
		$image_preview = $image_preview ? $image_preview : $default_image;
		?>
		<section class="cforex-admin-panel cforex-hero-settings">
			<?php $this->section_heading( 'طراحی صفحه اصلی', 'انتخاب نمای بخش Hero', 'نمایی را که در سمت راست عنوان اصلی سایت دیده می‌شود انتخاب کن. هر زمان بخواهی می‌توانی بین چارت متحرک و اسکرین‌شات محصول جابه‌جا شوی.' ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-settings-form">
				<input type="hidden" name="action" value="cforex_save_hero">
				<?php wp_nonce_field( 'cforex_save_hero' ); ?>
				<div class="cforex-hero-choice-grid">
					<label class="cforex-hero-choice">
						<input type="radio" name="hero_visual_mode" value="image" <?php checked( $mode, 'image' ); ?>>
						<span class="cforex-hero-choice__body"><strong>اسکرین‌شات محصول</strong><small>تصویر محیط ابزار با قاب مدرن، درخشش ظریف و افکت حرکتی هماهنگ با سایت.</small></span>
					</label>
					<label class="cforex-hero-choice">
						<input type="radio" name="hero_visual_mode" value="chart" <?php checked( $mode, 'chart' ); ?>>
						<span class="cforex-hero-choice__body"><strong>چارت متحرک نمایشی</strong><small>نمودار کندلی متحرک فعلی با نواحی و نشانه‌های تحلیلی؛ داده‌ها شبیه‌سازی‌شده‌اند.</small></span>
					</label>
				</div>
				<div class="cforex-hero-image-picker">
					<div class="cforex-hero-image-picker__preview">
						<?php if ( $image_preview ) : ?><img id="cforex-hero-image-preview" src="<?php echo esc_attr( $image_preview ); ?>" data-cforex-default-src="<?php echo esc_attr( $default_image ); ?>" alt="پیش‌نمایش تصویر بخش هرو"><?php else : ?><div class="cforex-hero-image-picker__empty">پس از افزودن تصویر پیش‌فرض یا انتخاب تصویر از کتابخانه رسانه، پیش‌نمایش اینجا نمایش داده می‌شود.</div><?php endif; ?>
					</div>
					<input type="hidden" id="cforex-hero-image-id" name="hero_visual_image_id" value="<?php echo esc_attr( $image_id ); ?>">
					<div class="cforex-hero-image-picker__actions">
						<button type="button" class="button button-primary" data-cforex-select-hero-image>انتخاب یا بارگذاری تصویر</button>
						<button type="button" class="button" data-cforex-reset-hero-image>بازگشت به تصویر پیش‌فرض</button>
					</div>
					<p class="description">تصویر را از کتابخانه رسانه وردپرس انتخاب کن یا همان‌جا تصویر جدید بارگذاری کن. تصویر فعلی فقط برای حالت «اسکرین‌شات محصول» استفاده می‌شود.</p>
				</div>
				<div class="cforex-form-footer"><button type="submit" class="button button-primary">ذخیره تنظیمات نمای هرو</button><span>تغییرات پس از ذخیره در صفحه اصلی اعمال می‌شود.</span></div>
			</form>
		</section>
		<?php
	}

	/** Configure the single square mark shared by the public logo and favicon. */
	private function render_brand( $settings ) {
		$logo_id = isset( $settings['brand_logo_id'] ) ? absint( $settings['brand_logo_id'] ) : 0;
		$default_logo = get_theme_file_uri( 'assets/images/cforex-mark.svg' );
		$preview = $logo_id && wp_attachment_is_image( $logo_id ) ? wp_get_attachment_image_url( $logo_id, 'large' ) : '';
		$preview = $preview ? $preview : $default_logo;
		?>
		<section class="cforex-admin-panel cforex-brand-settings">
			<?php $this->section_heading( 'هویت بصری سایت', 'لوگو و فاویکن یکپارچه', 'یک نشان مربعی انتخاب کن؛ همان فایل هم در کنار نام CFOREX در هدر و هم به‌عنوان آیکن مرورگر استفاده می‌شود.' ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-settings-form">
				<input type="hidden" name="action" value="cforex_save_brand">
				<?php wp_nonce_field( 'cforex_save_brand' ); ?>
				<div class="cforex-hero-image-picker cforex-brand-image-picker">
					<div class="cforex-hero-image-picker__preview">
						<img id="cforex-brand-image-preview" src="<?php echo esc_url( $preview ); ?>" data-cforex-default-src="<?php echo esc_url( $default_logo ); ?>" alt="پیش‌نمایش نشان برند CFOREX">
					</div>
					<input type="hidden" id="cforex-brand-image-id" name="brand_logo_id" value="<?php echo esc_attr( $logo_id ); ?>">
					<div class="cforex-hero-image-picker__actions">
						<button type="button" class="button button-primary" data-cforex-select-brand-image>انتخاب یا بارگذاری نشان</button>
						<button type="button" class="button" data-cforex-reset-brand-image>بازگشت به نشان پیش‌فرض</button>
					</div>
					<p class="description">تصویر باید مربعی و حداقل ۵۱۲×۵۱۲ پیکسل باشد. بهتر است فقط نماد برند و بدون نوشته باشد تا در اندازهٔ کوچک فاویکن واضح بماند. برای ذخیره، همین فایل به‌صورت هم‌زمان در هر دو جایگاه ثبت می‌شود.</p>
				</div>
				<div class="cforex-form-footer"><button type="submit" class="button button-primary">ذخیره لوگو و فاویکن</button><span>پس از ذخیره، کش مرورگر ممکن است برای نمایش آیکن جدید نیاز به تازه‌سازی داشته باشد.</span></div>
			</form>
		</section>
		<?php
	}

	private function render_business( $settings ) {
		?>
		<section class="cforex-admin-panel">
			<?php $this->section_heading( 'هویت فروشگاه', 'اطلاعات کسب‌وکار و پشتیبانی', 'این اطلاعات در صفحات تماس و اسناد حقوقی استفاده می‌شوند. فقط اطلاعات واقعی و قابل استناد را ثبت کن.' ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-settings-form">
				<input type="hidden" name="action" value="cforex_save_business">
				<?php wp_nonce_field( 'cforex_save_business' ); ?>
				<div class="cforex-form-grid">
					<div class="cforex-field"><label for="cf-business-name">نام تجاری</label><input id="cf-business-name" name="business_name" type="text" value="<?php echo esc_attr( $settings['business_name'] ); ?>" placeholder="CFOREX"></div>
					<div class="cforex-field"><label for="cf-legal-name">نام حقوقی فروشنده / صاحب کسب‌وکار</label><input id="cf-legal-name" name="legal_name" type="text" value="<?php echo esc_attr( $settings['legal_name'] ); ?>" placeholder="نام واقعی شخص یا شرکت"></div>
					<div class="cforex-field"><label for="cf-support-email">ایمیل رسمی پشتیبانی</label><input id="cf-support-email" name="support_email" type="email" value="<?php echo esc_attr( $settings['support_email'] ); ?>" placeholder="support@example.com" autocomplete="email"></div>
					<div class="cforex-field"><label for="cf-youtube-url">نشانی کانال YouTube</label><input id="cf-youtube-url" name="youtube_url" type="url" value="<?php echo esc_attr( $settings['youtube_url'] ); ?>" placeholder="https://www.youtube.com/@YourChannel"><small>تا زمان ثبت کانال رسمی، آیکن به جست‌وجوی CFOREX در YouTube می‌رود.</small></div>
					<div class="cforex-field"><label for="cf-business-country">کشور محل ثبت / فعالیت</label><input id="cf-business-country" name="business_country" type="text" value="<?php echo esc_attr( $settings['business_country'] ); ?>" placeholder="کشور واقعی ثبت کسب‌وکار"></div>
					<div class="cforex-field cforex-field--full"><label for="cf-address">نشانی ثبت‌شده کسب‌وکار</label><textarea id="cf-address" name="registered_address" rows="3" placeholder="نشانی کامل پستی"><?php echo esc_textarea( $settings['registered_address'] ); ?></textarea></div>
					<div class="cforex-field"><label for="cf-reg-number">شماره ثبت (در صورت وجود / الزام)</label><input id="cf-reg-number" name="registration_number" type="text" value="<?php echo esc_attr( $settings['registration_number'] ); ?>"></div>
					<div class="cforex-field"><label for="cf-vat-number">شماره مالیاتی / VAT ID</label><input id="cf-vat-number" name="vat_number" type="text" value="<?php echo esc_attr( $settings['vat_number'] ); ?>"></div>
				</div>
				<div class="cforex-form-footer"><button type="submit" class="button button-primary">ذخیره اطلاعات کسب‌وکار</button><span>ایمیل پشتیبانی در صفحه تماس استفاده می‌شود.</span></div>
			</form>
		</section>
		<?php
	}

	private function render_payments( $settings ) {
		$edd = function_exists( 'edd_get_currency' );
		$bundle_id = isset( $settings['download_id'] ) ? absint( $settings['download_id'] ) : 0;
		$readiness_message = cforex_core_gateway_readiness();
		$gateway_ready = '' === $readiness_message;
		$gateway_active = class_exists( 'DUSDT_Settings' );
		$gateway_settings_url = admin_url( 'options-general.php?page=direct-usdt-gateway' );
		$edd_payments_url = admin_url( 'edit.php?post_type=download&page=edd-settings&tab=payments' );
		?>
		<?php if ( ! $edd ) : ?>
			<section class="cforex-admin-panel"><div class="cforex-panel-heading"><div><h2>راه‌اندازی فروشگاه دیجیتال</h2><p>برای محصول، سبد خرید، سفارش و تحویل فایل ابتدا EDD لازم است.</p></div></div><div class="cforex-warning">برای مدیریت محصول و پرداخت، ابتدا Easy Digital Downloads را نصب و فعال کن.</div><a class="button button-primary" href="<?php echo esc_url( $this->install_plugin_url( 'easy digital downloads' ) ); ?>">نصب Easy Digital Downloads</a></section>
		<?php else : ?>
			<?php if ( $bundle_id && 'download' === get_post_type( $bundle_id ) ) : ?>
				<?php CFOREX_Product_Admin::render( $settings ); ?>
			<?php else : ?>
				<section class="cforex-admin-panel"><div class="cforex-panel-heading"><div><h2>محصول CFOREX Atlas</h2><p>ابتدا رکورد محصول را بساز؛ سپس قیمت، فایل ZIP و وضعیت انتشار را تکمیل کن.</p></div></div><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-admin-action-form"><input type="hidden" name="action" value="cforex_create_bundle_product"><?php wp_nonce_field( 'cforex_create_bundle_product' ); ?><button type="submit" class="button button-primary">ایجاد محصول</button></form></section>
			<?php endif; ?>
		<?php endif; ?>
		<section class="cforex-admin-panel cforex-payment-readiness">
			<div class="cforex-panel-heading"><div><h2>راه‌اندازی درگاه مستقیم USDT</h2><p>برای فعال‌شدن فروش واقعی، هر مرحله باید جداگانه تکمیل شود.</p></div><span class="cforex-panel-icon dashicons dashicons-lock"></span></div>
			<div class="cforex-payment-links"><a class="button" href="<?php echo esc_url( $gateway_active ? $gateway_settings_url : admin_url( 'plugins.php' ) ); ?>"><?php echo $gateway_active ? 'تنظیمات Direct USDT Gateway' : 'فعال‌کردن افزونه Direct USDT Gateway'; ?></a><?php if ( $edd ) : ?><a class="button" href="<?php echo esc_url( $edd_payments_url ); ?>">روش‌های پرداخت EDD</a><?php endif; ?></div>
			<?php if ( ! $gateway_active ) : ?><div class="cforex-payment-blocker"><b>افزونه درگاه هنوز فعال نیست.</b><span>از صفحه افزونه‌ها، Direct USDT Gateway را فعال کن؛ سپس RPC و آدرس‌های دریافت را تنظیم کن.</span></div>
			<?php elseif ( ! $gateway_ready ) : ?><div class="cforex-payment-blocker"><b>درگاه هنوز آمادهٔ فروش نیست.</b><span><?php echo esc_html( $readiness_message ); ?></span></div>
			<?php else : ?><div class="cforex-payment-success"><b>پیش‌نیازهای فنی کامل است.</b><span>درگاه را فقط پس از تکمیل تست پرداخت واقعی روی هر سه شبکه فعال کن.</span></div><?php endif; ?>
			<?php if ( $gateway_active && method_exists( 'DUSDT_Settings', 'network_status' ) ) : ?>
				<div class="cforex-payment-network-grid">
					<?php foreach ( array( 'tron' => array( 'TRON', 'USDT · TRC20' ), 'ethereum' => array( 'Ethereum', 'USDT · ERC20' ), 'bsc' => array( 'BNB Smart Chain', 'Binance-Peg BSC-USD · BEP20' ) ) as $network => $labels ) : $status = DUSDT_Settings::network_status( $network ); ?>
						<div class="cforex-payment-network <?php echo $status['ready'] ? 'is-ready' : 'is-pending'; ?>"><div><b><?php echo esc_html( $labels[0] ); ?></b><span><?php echo esc_html( $labels[1] ); ?></span></div><strong><?php echo $status['ready'] ? 'آماده' : 'نیازمند تنظیم'; ?></strong><small>RPC: <?php echo esc_html( (string) $status['rpc_count'] ); ?> · آدرس آزاد: <?php echo esc_html( (string) $status['available'] ); ?> · روش EDD: <?php echo $status['method_active'] ? 'فعال' : 'غیرفعال'; ?></small></div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<div class="cforex-admin-steps cforex-payment-steps">
				<li><span>۱</span><div><b>تنظیم شبکه‌ها و کیف پول‌های دریافت</b><small>در تنظیمات درگاه برای هر سه شبکه RPC امن و آدرس عمومیِ استفاده‌نشده وارد و شبکه را فعال کن.</small></div></li>
				<li><span>۲</span><div><b>فعال‌کردن روش‌های پرداخت در EDD</b><small>از Downloads ← Settings ← Payments هر سه روش TRC20، ERC20 و BEP20 را فعال کن.</small></div></li>
				<li><span>۳</span><div><b>تکمیل محصول و صفحات فروش</b><small>محصول باید منتشرشده، با قیمت ثابت USD و دقیقاً یک فایل ZIP باشد؛ صفحات Checkout و Confirmation نیز باید منتشر باشند.</small></div></li>
				<li><span>۴</span><div><b>فعال‌سازی نهایی فروش در CFOREX</b><small>پس از رفع پیام بالا و انجام تست کم‌مبلغ واقعی روی هر شبکه، گزینه فعال‌سازی را ذخیره کن.</small></div></li>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cforex-settings-form cforex-payment-toggle-form"><input type="hidden" name="action" value="cforex_save_payments"><input type="hidden" name="download_id" value="<?php echo esc_attr( $bundle_id ); ?>"><?php wp_nonce_field( 'cforex_save_payments' ); ?>
				<?php if ( $gateway_ready ) : ?><label class="cforex-switch-row"><input type="checkbox" name="payment_enabled" value="1" <?php checked( ! empty( $settings['payment_enabled'] ) ); ?>><span class="cforex-switch"></span><span><b>فعال‌سازی نمایش و خرید بسته در سایت</b><small>این گزینه فقط پس از آماده‌بودن EDD، شبکه‌ها، آدرس‌ها، صفحات و فایل محصول قابل فعال‌سازی است.</small></span></label>
				<?php else : ?><input type="hidden" name="payment_enabled" value="0"><div class="cforex-warning">گزینه فعال‌سازی نهایی تا زمان رفع پیش‌نیازها قفل است. علت دقیق در وضعیت بالا نمایش داده شده است.</div><?php endif; ?>
				<div class="cforex-form-footer"><button type="submit" class="button button-primary">ذخیره وضعیت فروش CFOREX</button><span>غیرفعال‌کردن این گزینه، دکمه خرید را از صفحات محصول پنهان می‌کند.</span></div>
			</form>
		</section>
		<?php
	}

	private function direct_usdt_source_dir() {
		$candidates = array();
		$core_real_path = realpath( CFOREX_CORE_PATH );
		if ( $core_real_path ) {
			$candidates[] = trailingslashit( dirname( $core_real_path ) ) . 'direct-usdt-gateway';
		}
		$candidates[] = trailingslashit( dirname( untrailingslashit( CFOREX_CORE_PATH ) ) ) . 'direct-usdt-gateway';
		foreach ( array_unique( $candidates ) as $candidate ) {
			if ( is_file( trailingslashit( $candidate ) . 'direct-usdt-gateway.php' ) ) {
				return untrailingslashit( $candidate );
			}
		}
		return '';
	}

	private function direct_usdt_plugin_info() {
		$plugin_file = 'direct-usdt-gateway/direct-usdt-gateway.php';
		if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$plugin_dir = trailingslashit( WP_PLUGIN_DIR ) . 'direct-usdt-gateway';
		$plugin_path = trailingslashit( $plugin_dir ) . 'direct-usdt-gateway.php';
		$file_exists = is_file( $plugin_path );
		$plugins = get_plugins();
		if ( $file_exists && ! isset( $plugins[ $plugin_file ] ) ) {
			wp_clean_plugins_cache( true );
			$plugins = get_plugins();
		}
		$recognized = isset( $plugins[ $plugin_file ] );
		$active = function_exists( 'is_plugin_active' ) && is_plugin_active( $plugin_file );
		$source_dir = $this->direct_usdt_source_dir();
		$source_path = $source_dir ? trailingslashit( $source_dir ) . 'direct-usdt-gateway.php' : '';
		$source_data = $source_path && is_file( $source_path ) ? get_plugin_data( $source_path, false, false ) : array();
		$source_version = isset( $source_data['Version'] ) ? (string) $source_data['Version'] : '';
		$installed_version = $recognized && ! empty( $plugins[ $plugin_file ]['Version'] ) ? (string) $plugins[ $plugin_file ]['Version'] : '';
		$source_real_path = $source_dir ? realpath( $source_dir ) : false;
		$target_real_path = is_dir( $plugin_dir ) ? realpath( $plugin_dir ) : false;
		$is_linked_to_source = $source_real_path && $target_real_path && $source_real_path === $target_real_path;
		$needs_sync = $file_exists && $recognized && $source_dir && $source_version && $installed_version && ! $is_linked_to_source && version_compare( $source_version, $installed_version, '>' );
		return array(
			'file' => $plugin_file,
			'path' => $plugin_path,
			'exists' => $file_exists,
			'directory_exists' => file_exists( $plugin_dir ),
			'recognized' => $recognized,
			'active' => $active,
			'source_dir' => $source_dir,
			'source_exists' => (bool) $source_dir,
			'source_version' => $source_version,
			'installed_version' => $installed_version,
			'needs_sync' => (bool) $needs_sync,
			'can_sync' => (bool) ( $needs_sync && is_dir( $plugin_dir ) && is_writable( $plugin_dir ) && ! is_link( $plugin_dir ) ),
			'can_install' => ! $file_exists && ! file_exists( $plugin_dir ) && $source_dir && is_dir( WP_PLUGIN_DIR ) && is_writable( WP_PLUGIN_DIR ),
			'name' => $recognized && ! empty( $plugins[ $plugin_file ]['Name'] ) ? $plugins[ $plugin_file ]['Name'] : 'Direct USDT Gateway',
		);
	}

	private function render_admin_appearance() {
		$current = get_option( 'cforex_admin_appearance', 'cforex' );
		if ( ! in_array( $current, array( 'wordpress', 'cforex' ), true ) ) $current = 'cforex';
		?>
		<section class="cforex-admin-panel cforex-admin-appearance-panel">
			<?php $this->section_heading( 'ADMINISTRATION APPEARANCE', 'انتخاب پوستهٔ پیشخوان', 'این انتخاب برای همهٔ صفحات مدیریت وردپرس، از جمله فهرست افزونه‌ها، تنظیمات، رسانه و سفارش‌های EDD اعمال می‌شود.' ); ?>
			<div class="cforex-admin-theme-grid">
				<article class="cforex-admin-theme-choice <?php echo 'wordpress' === $current ? 'is-selected' : ''; ?>">
					<div class="cforex-admin-theme-preview cforex-admin-theme-preview--wordpress"><span></span><i></i><b></b><small></small></div>
					<div class="cforex-admin-theme-choice__copy"><span class="cforex-theme-eyebrow">WORDPRESS CORE</span><h3>پوستهٔ اصلی وردپرس</h3><p>ظاهر استاندارد و دست‌نخوردهٔ وردپرس؛ بدون رنگ‌بندی، فونت و استایل اختصاصی CFOREX.</p></div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="cforex_save_admin_appearance"><input type="hidden" name="admin_appearance" value="wordpress"><?php wp_nonce_field( 'cforex_save_admin_appearance' ); ?><button type="submit" class="button <?php echo 'wordpress' === $current ? 'button-primary' : 'button-secondary'; ?>"><?php echo 'wordpress' === $current ? 'پوستهٔ فعال' : 'انتخاب پوستهٔ وردپرس'; ?></button></form>
				</article>
				<article class="cforex-admin-theme-choice <?php echo 'cforex' === $current ? 'is-selected' : ''; ?>">
					<div class="cforex-admin-theme-preview cforex-admin-theme-preview--cforex"><span></span><i></i><b></b><small></small></div>
					<div class="cforex-admin-theme-choice__copy"><span class="cforex-theme-eyebrow">CFOREX DESIGN SYSTEM</span><h3>پوستهٔ اختصاصی CFOREX</h3><p>تم تیره، رنگ‌های برند، فونت Estedad و هماهنگی رابط کاربری وردپرس، افزونه‌ها و EDD.</p></div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="cforex_save_admin_appearance"><input type="hidden" name="admin_appearance" value="cforex"><?php wp_nonce_field( 'cforex_save_admin_appearance' ); ?><button type="submit" class="button <?php echo 'cforex' === $current ? 'button-primary' : 'button-secondary'; ?>"><?php echo 'cforex' === $current ? 'پوستهٔ فعال' : 'انتخاب پوستهٔ CFOREX'; ?></button></form>
				</article>
			</div>
			<p class="cforex-admin-appearance-note">پس از انتخاب، صفحهٔ مدیریت دوباره بارگذاری می‌شود. در حالت وردپرس، استایل و فونت سفارشی CFOREX کاملاً از پیشخوان حذف می‌شوند؛ ظاهر خود وب‌سایت تغییری نمی‌کند.</p>
		</section>
		<?php
	}

	private function render_setup() {
		$edd = function_exists( 'edd_get_currency' );
		$gateway_plugin = $this->direct_usdt_plugin_info();
		$polylang = function_exists( 'pll_the_languages' );
		?>
		<div class="cforex-admin-columns">
			<section class="cforex-admin-panel">
				<?php $this->section_heading( 'وابستگی‌های ضروری', 'افزونه‌های فروشگاه', 'برای مدیریت زبان‌ها و فروش فایل EDD و Polylang لازم‌اند؛ برای پذیرش مستقیم USDT، افزونه مستقل درگاه هم باید فعال و تنظیم شود.' ); ?>
				<div class="cforex-plugin-row"><div><b>Easy Digital Downloads</b><small>محصول دیجیتال، سبد خرید، Checkout، سفارش‌ها، رسید و تحویل فایل.</small></div><?php if ( $edd ) : ?><span class="cforex-state cforex-state--publish">فعال</span><?php else : ?><a class="button button-primary" href="<?php echo esc_url( $this->install_plugin_url( 'easy digital downloads' ) ); ?>">نصب افزونه</a><?php endif; ?></div>
				<div class="cforex-plugin-row"><div><b>Polylang</b><small>زبان‌های مستقل برای وب‌سایت و صفحه‌های ترجمه‌شده؛ زبان پیشخوان حساب کاربری جدا می‌ماند.</small></div><?php if ( $polylang ) : ?><span class="cforex-state cforex-state--publish">فعال</span><?php else : ?><a class="button button-primary" href="<?php echo esc_url( $this->install_plugin_url( 'polylang' ) ); ?>">نصب افزونه</a><?php endif; ?></div>
				<div class="cforex-plugin-row"><div><b>CFOREX Core</b><small>افزونه اختصاصی پروژه، داخل همین مخزن و پوشه wp-content/plugins قرار دارد.</small></div><span class="cforex-state cforex-state--publish">در حال اجرا</span></div>
				<div class="cforex-plugin-row cforex-plugin-row--gateway">
					<div><b><?php echo esc_html( $gateway_plugin['name'] ); ?></b><small>درگاه مستقل و خودمیزبان برای پرداخت مستقیم USDT در سه شبکه؛ کد منبع آن کنار CFOREX Core در همین مخزن است.</small></div>
					<?php if ( $gateway_plugin['active'] && class_exists( 'DUSDT_Settings' ) ) : ?>
						<span class="cforex-state cforex-state--publish">فعال و بارگذاری‌شده</span><a class="button" href="<?php echo esc_url( admin_url( 'options-general.php?page=direct-usdt-gateway' ) ); ?>">تنظیمات و وضعیت</a>
					<?php elseif ( $gateway_plugin['recognized'] && $edd ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="cforex_install_direct_usdt_gateway"><?php wp_nonce_field( 'cforex_install_direct_usdt_gateway' ); ?><button type="submit" class="button button-primary">فعال‌سازی افزونه</button></form>
					<?php elseif ( ! $gateway_plugin['exists'] && $gateway_plugin['can_install'] && $edd ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="cforex_install_direct_usdt_gateway"><?php wp_nonce_field( 'cforex_install_direct_usdt_gateway' ); ?><button type="submit" class="button button-primary">نصب درگاه در وردپرس و فعال‌سازی</button></form>
						<small class="cforex-plugin-path" dir="ltr">Source: <?php echo esc_html( $gateway_plugin['source_dir'] ); ?></small>
					<?php elseif ( ! $gateway_plugin['exists'] && ! $edd ) : ?>
						<span class="cforex-state cforex-state--warning">ابتدا EDD را فعال کن</span><a class="button button-primary" href="<?php echo esc_url( $this->install_plugin_url( 'easy digital downloads' ) ); ?>">نصب EDD</a>
					<?php elseif ( ! $gateway_plugin['exists'] && $gateway_plugin['directory_exists'] ) : ?>
						<span class="cforex-state cforex-state--warning">پوشهٔ مقصد ناقص است</span><small class="cforex-plugin-path" dir="ltr">Expected file: <?php echo esc_html( $gateway_plugin['path'] ); ?></small>
					<?php elseif ( ! $gateway_plugin['exists'] ) : ?>
						<span class="cforex-state cforex-state--warning">فایل منبع/دسترسی نصب موجود نیست</span><small class="cforex-plugin-path" dir="ltr">WP Plugin Dir: <?php echo esc_html( WP_PLUGIN_DIR ); ?></small><small class="cforex-plugin-path" dir="ltr">Source: <?php echo esc_html( $gateway_plugin['source_dir'] ? $gateway_plugin['source_dir'] : 'not found' ); ?></small>
					<?php else : ?>
						<span class="cforex-state cforex-state--warning">وردپرس فایل را نمی‌شناسد</span><small class="cforex-plugin-path" dir="ltr">File exists: <?php echo esc_html( $gateway_plugin['path'] ); ?></small><a class="button" href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>">بررسی فهرست افزونه‌ها</a>
					<?php endif; ?>
					<?php if ( ! empty( $gateway_plugin['needs_sync'] ) && ! empty( $gateway_plugin['can_sync'] ) ) : ?>
						<form class="cforex-gateway-sync-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="cforex_sync_direct_usdt_gateway"><?php wp_nonce_field( 'cforex_sync_direct_usdt_gateway' ); ?><button type="submit" class="button button-primary">همگام‌سازی نسخهٔ جدید درگاه</button><small>نسخهٔ نصب‌شده: <?php echo esc_html( $gateway_plugin['installed_version'] ); ?> · نسخهٔ مخزن: <?php echo esc_html( $gateway_plugin['source_version'] ); ?></small></form>
					<?php elseif ( ! empty( $gateway_plugin['needs_sync'] ) ) : ?>
						<span class="cforex-state cforex-state--warning">نسخهٔ جدید در مخزن موجود است، اما پوشهٔ نصب قابل نوشتن نیست یا مسیر آن لینک جداگانه است.</span>
					<?php endif; ?>
				</div>
				<div class="cforex-notice cforex-notice--warning">درگاه Direct USDT Gateway یک افزونه مستقل است؛ تنظیمات شبکه و آدرس‌های دریافت را فقط از صفحه تنظیمات همان افزونه مدیریت کن.</div>
			</section>
			<aside class="cforex-admin-panel">
				<?php $this->section_heading( 'ویرایش کامل', 'راهنمای مدیریت قالب' ); ?>
				<ol class="cforex-admin-steps">
					<li><span>۱</span><div><b>محتوای صفحه‌ها</b><small>برگه‌ها ← همه برگه‌ها؛ متن، تصویر، دکمه و بخش‌ها را با ویرایشگر بلوکی تغییر بده.</small></div></li>
					<li><span>۲</span><div><b>هدر، فوتر و قالب‌ها</b><small>نمایش ← ویرایشگر؛ قالب‌ها و بخش‌های الگو را باز و ویرایش کن.</small></div></li>
					<li><span>۳</span><div><b>الگوهای آماده CFOREX</b><small>در ویرایشگر بلوکی، Inserter ← Patterns ← CFOREX Sections.</small></div></li>
					<li><span>۴</span><div><b>رنگ و تایپوگرافی</b><small>در Site Editor ← Styles، پالت، فونت‌ها، فاصله‌ها و ظاهر کلی را تنظیم کن.</small></div></li>
				</ol>
			</aside>
		</div>
		<?php
	}

	private function render_tab_content( $tab, $settings, $pages ) {
		switch ( $tab ) {
			case 'content':
				$this->render_content( $pages );
				break;
			case 'hero':
				$this->render_hero( $settings );
				break;
			case 'brand':
				$this->render_brand( $settings );
				break;
			case 'languages':
				$this->render_languages();
				break;
			case 'business':
				$this->render_business( $settings );
				break;
			case 'payments':
				$this->render_payments( $settings );
				break;
			case 'appearance':
				$this->render_admin_appearance();
				break;
			case 'setup':
				$this->render_setup();
				break;
			case 'overview':
			default:
				$this->render_overview( $settings, $pages );
				break;
		}
	}

	/** Return only the selected CFOREX panel instead of rendering a full admin document. */
	public function ajax_load_admin_tab() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
		}
		check_ajax_referer( 'cforex_load_admin_tab', 'nonce' );

		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'overview';
		$allowed_tabs = array( 'overview', 'content', 'hero', 'brand', 'languages', 'business', 'payments', 'appearance', 'setup' );
		if ( ! in_array( $tab, $allowed_tabs, true ) ) {
			wp_send_json_error( array( 'message' => 'Invalid CFOREX tab.' ), 400 );
		}

		$settings = cforex_core_get_settings();
		$pages = in_array( $tab, array( 'overview', 'content' ), true ) ? CFOREX_Site_Setup::get_page_status() : array();
		ob_start();
		$this->render_tab_content( $tab, $settings, $pages );
		$html = ob_get_clean();

		wp_send_json_success(
			array(
				'tab'  => $tab,
				'html' => $html,
			)
		);
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings = cforex_core_get_settings();
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
		$allowed_tabs = array( 'overview', 'content', 'hero', 'brand', 'languages', 'business', 'payments', 'appearance', 'setup' );
		if ( ! in_array( $tab, $allowed_tabs, true ) ) {
			$tab = 'overview';
		}
		$pages = in_array( $tab, array( 'overview', 'content' ), true ) ? CFOREX_Site_Setup::get_page_status() : array();
		?>
		<div class="wrap cforex-admin-wrap" dir="rtl" lang="fa">
			<header class="cforex-admin-hero">
				<div class="cforex-admin-brand"><img class="cforex-admin-mark" src="<?php echo esc_url( function_exists( 'get_theme_file_uri' ) ? get_theme_file_uri( 'assets/images/cforex-mark.svg' ) : '' ); ?>" alt="CFOREX"><div><p class="cforex-admin-kicker">CFOREX CONTROL CENTER</p><h1>مرکز مدیریت CFOREX</h1><p>مدیریت محتوای سایت، زبان‌ها، اطلاعات کسب‌وکار و فروش بسته متاتریدر ۵</p></div></div>
				<div class="cforex-admin-version"><span class="cforex-live-dot"></span> نسخه <?php echo esc_html( CFOREX_CORE_VERSION ); ?></div>
			</header>
			<?php $this->notice(); ?>
			<?php $this->tabs( $tab ); ?>
			<div class="cforex-admin-content" aria-live="polite">
			<?php $this->render_tab_content( $tab, $settings, $pages ); ?>
			</div>
			<footer class="cforex-admin-footer"><span>CFOREX CONTROL CENTER</span><span>مدیریت مستقل وب‌سایت و زبان پیشخوان · فروش نرم‌افزارهای MetaTrader 5</span></footer>
		</div>
		<?php
	}

}
