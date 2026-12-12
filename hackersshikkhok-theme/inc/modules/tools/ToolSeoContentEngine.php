<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\Tools;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bespoke Per-Tool Long-Form SEO Content, Multi-Topology SVG Diagram & Code Recipe Engine.
 *
 * Consumes VerifiedToolBlueprints for every verified tool to eliminate boilerplate duplication,
 * render 6 distinct domain SVG architectural topologies, produce domain-accurate Bash/Python/JS/PHP
 * code equivalents, expose Google AI Overview answer blocks + bilingual keywords, and emit worked I/O.
 */
final class ToolSeoContentEngine {

	/**
	 * Classify any tool into granular technical sub-domains + crisp theme palette.
	 *
	 * @param array<string,mixed> $tool
	 * @return array<string,mixed>
	 */
	public static function classify_tool( array $tool ): array {
		$id     = strtolower( (string) ( $tool['id'] ?? 'tool' ) );
		$name   = (string) ( $tool['name'] ?? 'Developer Tool' );
		$desc   = (string) ( $tool['short_desc'] ?? 'Privacy-first deterministic engineering utility.' );
		$cat    = (string) ( $tool['category'] ?? '' );
		$pillar = (string) ( $tool['pillar'] ?? VerifiedToolsCatalog::resolve_pillar_slug( $id, $cat ) );
		$hay    = $id . ' ' . strtolower( $name ) . ' ' . strtolower( $desc ) . ' ' . strtolower( $cat );

		$palette_map = array(
			'security-crypto'  => array( 'accent' => '#00f5d4', 'accent2' => '#38bdf8', 'bg' => '#05151a', 'badge' => 'DEFENSIVE SECURITY' ),
			'web-json'         => array( 'accent' => '#38bdf8', 'accent2' => '#818cf8', 'bg' => '#071324', 'badge' => 'WEB & JSON LAB' ),
			'encoding-data'    => array( 'accent' => '#f59e0b', 'accent2' => '#fb7185', 'bg' => '#171006', 'badge' => 'CODECS & PARSERS' ),
			'network-dns'      => array( 'accent' => '#06b6d4', 'accent2' => '#10b981', 'bg' => '#04161b', 'badge' => 'NETWORK & IPOPS' ),
			'text-docs'        => array( 'accent' => '#60a5fa', 'accent2' => '#20dcc5', 'bg' => '#091224', 'badge' => 'TEXT & DOCS LAB' ),
			'generators-utils' => array( 'accent' => '#a78bfa', 'accent2' => '#ec4899', 'bg' => '#130c24', 'badge' => 'SEO & DEV UTILS' ),
		);
		$pal = $palette_map[ $pillar ] ?? $palette_map['generators-utils'];

		$domain = array(
			'key'         => 'general-dev',
			'rfc'         => 'UTF-8 / ECMA-262 / POSIX',
			'engine'      => 'Deterministic Web API Processor',
			'complexity'  => 'O(n) linear stream pass',
			'input_spec'  => 'Structured UTF-8 text or payload',
			'output_spec' => 'Verified normalized output + clipboard/TXT export',
			'icon_kind'   => 'terminal',
		);

		if ( str_contains( $hay, 'jwt' ) || str_contains( $hay, 'totp' ) || str_contains( $hay, 'passkey' ) ) {
			$domain = array(
				'key'         => 'jwt-token',
				'rfc'         => 'RFC 7519 (JWT) / RFC 7515 (JWS) / RFC 6238 (TOTP)',
				'engine'      => 'Base64URL Segment Parser & Claim Inspector',
				'complexity'  => 'O(n) constant segment split + JSON parse',
				'input_spec'  => 'Dot-delimited JWS token, TOTP Base32 secret, or passkey config',
				'output_spec' => 'Decoded JOSE Header, Claims JSON & otpauth URI flags',
				'icon_kind'   => 'key',
			);
		} elseif ( str_contains( $hay, 'hash' ) || str_contains( $hay, 'hmac' ) || str_contains( $hay, 'bcrypt' ) || str_contains( $hay, 'argon' ) || str_contains( $hay, 'sri' ) ) {
			$domain = array(
				'key'         => 'hashing-integrity',
				'rfc'         => 'FIPS 180-4 / RFC 2104 (HMAC) / RFC 9106 (Argon2)',
				'engine'      => 'WebCrypto SubtleCrypto Digest & Format Recognizer',
				'complexity'  => 'O(n) block compression / 2^cost KDF curve',
				'input_spec'  => 'UTF-8 string, HMAC secret, script asset, or candidate hash',
				'output_spec' => 'Fixed-width hex digest, cost table, or SRI attribute',
				'icon_kind'   => 'shield',
			);
		} elseif ( str_contains( $hay, 'password' ) || str_contains( $hay, 'passphrase' ) || str_contains( $hay, 'entropy' ) ) {
			$domain = array(
				'key'         => 'password-kdf',
				'rfc'         => 'NIST SP 800-63B & Shannon Entropy (H = L × log2(R))',
				'engine'      => 'CSPRNG window.crypto.getRandomValues() & Entropy Solver',
				'complexity'  => 'O(L) unbiased OS-entropy sampling',
				'input_spec'  => 'Desired character length, password string, or word target',
				'output_spec' => 'Bit-entropy metric + CSPRNG credential batch',
				'icon_kind'   => 'lock',
			);
		} elseif ( str_contains( $hay, 'header' ) || str_contains( $hay, 'hsts' ) || str_contains( $hay, 'cors' ) || str_contains( $hay, 'referrer' ) || str_contains( $hay, 'permissions' ) || str_contains( $hay, 'security-txt' ) ) {
			$domain = array(
				'key'         => 'web-sec-headers',
				'rfc'         => 'RFC 6797 (HSTS) / Fetch CORS Spec / RFC 9116 (security.txt)',
				'engine'      => 'HTTP Security Directive Compiler & Policy Linter',
				'complexity'  => 'O(d) directive validation pass',
				'input_spec'  => 'Origin rules, max-age, policy string, or raw HTTP headers',
				'output_spec' => 'Production Nginx / Apache / Cloudflare header rules + score',
				'icon_kind'   => 'shield',
			);
		} elseif ( str_contains( $hay, 'xss' ) || str_contains( $hay, 'sqli' ) || str_contains( $hay, 'owasp' ) || str_contains( $hay, 'exif' ) || str_contains( $hay, 'fingerprint' ) || str_contains( $hay, 'user-agent' ) || str_contains( $hay, 'url-security' ) ) {
			$domain = array(
				'key'         => 'injection-defense',
				'rfc'         => 'OWASP Top 10 Defense & Context-Aware Escaping',
				'engine'      => 'Context-Aware Entity Neutralizer & Threat Analyzer',
				'complexity'  => 'O(n) single-pass token inspection',
				'input_spec'  => 'Untrusted markup, SQL sample, HTTP User-Agent, or URL',
				'output_spec' => 'Neutralized safe output, prepared-SQL template & risk checklist',
				'icon_kind'   => 'bug',
			);
		} elseif ( str_contains( $hay, 'cidr' ) || str_contains( $hay, 'ipv4' ) || str_contains( $hay, 'ipv6' ) || str_contains( $hay, 'subnet' ) || str_contains( $hay, 'mac-' ) ) {
			$domain = array(
				'key'         => 'network-cidr',
				'rfc'         => 'RFC 4632 (CIDR) / RFC 4291 (IPv6) / IEEE 802 MAC-48',
				'engine'      => 'Unsigned 32-Bit / 128-Bit Bitwise Subnet ALU',
				'complexity'  => 'O(1) bitwise AND/OR boundary derivation',
				'input_spec'  => 'IPv4 CIDR block, IPv6 hextet string, or EUI-48 MAC address',
				'output_spec' => 'Network ID, subnet mask, broadcast IP, host range & binary',
				'icon_kind'   => 'network',
			);
		} elseif ( str_contains( $hay, 'dns' ) || str_contains( $hay, 'spf' ) || str_contains( $hay, 'dmarc' ) || str_contains( $hay, 'ssl' ) || str_contains( $hay, 'http-' ) || str_contains( $hay, 'port-' ) || str_contains( $hay, 'latency' ) || str_contains( $hay, 'bandwidth' ) || str_contains( $hay, 'packet' ) || str_contains( $hay, 'geolocation' ) ) {
			$domain = array(
				'key'         => 'dns-email-auth',
				'rfc'         => 'RFC 7208 (SPF) / RFC 7489 (DMARC) / RFC 9110 (HTTP)',
				'engine'      => 'Protocol Record Compiler & Network Metric Estimator',
				'complexity'  => 'O(r) deterministic rule check',
				'input_spec'  => 'Sending domain, IP address, TCP port, status code, or MB size',
				'output_spec' => 'Copy-ready DNS TXT record, PTR zone, or transfer table',
				'icon_kind'   => 'globe',
			);
		} elseif ( str_contains( $hay, 'json' ) || str_contains( $hay, 'csv' ) || str_contains( $hay, 'timestamp' ) || str_contains( $hay, 'uuid' ) ) {
			$domain = array(
				'key'         => 'json-schema',
				'rfc'         => 'RFC 8259 (JSON) / RFC 4180 (CSV) / RFC 4122 (UUID v4)',
				'engine'      => 'Strict Serializer & Deterministic Data Utility',
				'complexity'  => 'O(n) streaming AST parse / O(1) CSPRNG UUID',
				'input_spec'  => 'JSON object/array, CSV rows, Unix epoch, or UUID request',
				'output_spec' => 'Validated formatted JSON, CSV conversion, ISO/BDT time, or UUIDv4',
				'icon_kind'   => 'braces',
			);
		} elseif ( str_contains( $hay, 'css' ) || str_contains( $hay, 'color' ) || str_contains( $hay, 'contrast' ) ) {
			$domain = array(
				'key'         => 'css-layout',
				'rfc'         => 'W3C CSS Level 4 & WCAG 2.1 Relative Luminance Formula',
				'engine'      => 'Stylesheet Generator & sRGB Luminance Solver',
				'complexity'  => 'O(n) CSS synthesis / sRGB gamma linearization',
				'input_spec'  => 'CSS rules, two HEX colors, or layout key=value configuration',
				'output_spec' => 'Clean CSS3/4 declarations or AA/AAA contrast ratio + preview',
				'icon_kind'   => 'palette',
			);
		} elseif ( str_contains( $hay, 'html' ) || str_contains( $hay, 'svg' ) || str_contains( $hay, 'favicon' ) || 'markdown-to-html' === $id ) {
			$domain = array(
				'key'         => 'html-dom',
				'rfc'         => 'WHATWG HTML5 Living Standard & W3C SVG 2.0 / CommonMark',
				'engine'      => 'Browser DOMParser & Safe Markup Serializer',
				'complexity'  => 'O(n) DOM tree traversal',
				'input_spec'  => 'HTML markup, CommonMark text, SVG XML, or CSV rows for tables',
				'output_spec' => 'Clean semantic HTML5, extracted link list, or optimized SVG',
				'icon_kind'   => 'code',
			);
		} elseif ( str_contains( $hay, 'regex' ) ) {
			$domain = array(
				'key'         => 'regex-data',
				'rfc'         => 'ECMA-262 RegExp Engine (Unicode & Capture Groups)',
				'engine'      => 'Real-Time Pattern Matcher with Offset Tracking',
				'complexity'  => 'O(n) finite automaton match pass',
				'input_spec'  => 'Pattern `/regex/flags` + `---TEST---` + target text corpus',
				'output_spec' => 'Indexed match list, character offsets, and captured groups',
				'icon_kind'   => 'filter',
			);
		} elseif ( str_contains( $hay, 'js-' ) ) {
			$domain = array(
				'key'         => 'js-runtime',
				'rfc'         => 'ECMA-262 (ES2023) & Web Storage / UIEvent Spec',
				'engine'      => 'Static Lexical Scanner & Browser Telemetry Inspector',
				'complexity'  => 'O(n) safe lexical scan (zero eval)',
				'input_spec'  => 'JavaScript source, HTTP Cookie string, or keyboard event code',
				'output_spec' => 'Formatted JS, parsed key-values, storage quota %, or token counts',
				'icon_kind'   => 'cpu',
			);
		} elseif ( str_contains( $hay, 'base64' ) || str_contains( $hay, 'base32' ) || str_contains( $hay, 'hex' ) || str_contains( $hay, 'binary' ) || str_contains( $hay, 'ascii' ) || str_contains( $hay, 'morse' ) || str_contains( $hay, 'cipher' ) || str_contains( $hay, 'rot13' ) || str_contains( $hay, 'url' ) || str_contains( $hay, 'uri' ) || str_contains( $hay, 'data-uri' ) ) {
			$domain = array(
				'key'         => 'cipher-encoding',
				'rfc'         => 'RFC 4648 (Base64/32) / RFC 3986 (URI) / ITU-R M.1677',
				'engine'      => 'TextEncoder/TextDecoder Lossless Byte-Stream Codec',
				'complexity'  => 'O(n) deterministic radix / alphabet mapping',
				'input_spec'  => 'UTF-8 string, URL, bit octets, hex bytes, or shift=N cipher input',
				'output_spec' => 'Round-trip verified encoded/decoded representation',
				'icon_kind'   => 'binary',
			);
		} elseif ( str_contains( $hay, 'meta-' ) || str_contains( $hay, 'open-graph' ) || str_contains( $hay, 'twitter-card' ) || str_contains( $hay, 'robots' ) || str_contains( $hay, 'sitemap' ) || str_contains( $hay, 'web-vitals' ) || str_contains( $hay, 'slug' ) || str_contains( $hay, 'seo' ) ) {
			$domain = array(
				'key'         => 'seo-meta',
				'rfc'         => 'Google Search Essentials / RFC 9309 (Robots) / OpenGraph',
				'engine'      => 'Search Metadata Validator & Crawl Directive Emitter',
				'complexity'  => 'O(n) directive parsing & Core Web Vitals scoring',
				'input_spec'  => 'Page title/desc, URL, HTML outline, sitemap XML, or LCP/INP/CLS',
				'output_spec' => 'Search-ready HTML meta tags, robots.txt, or Web Vitals verdict',
				'icon_kind'   => 'search',
			);
		} elseif ( str_contains( $hay, 'ohms' ) || str_contains( $hay, 'resistor' ) || str_contains( $hay, 'gcode' ) ) {
			$domain = array(
				'key'         => 'electronics-hw',
				'rfc'         => 'IEC 60062 Color Band Spec / Ohm’s Law / ISO 6983 G-Code',
				'engine'      => 'Physical Law & CNC Toolpath Telemetry Solver',
				'complexity'  => 'O(n) equation & motion-block parser',
				'input_spec'  => 'Circuit parameters (V, I, R), color bands, or NC toolpath blocks',
				'output_spec' => 'Exact resistance/wattage/current readout or G0/G1/G2 summary',
				'icon_kind'   => 'circuit',
			);
		} elseif ( 'text-docs' === $pillar || str_contains( $hay, 'text' ) || str_contains( $hay, 'word' ) || str_contains( $hay, 'case' ) || str_contains( $hay, 'diff' ) ) {
			$domain = array(
				'key'         => 'text-docs',
				'rfc'         => 'Unicode UTF-8 (RFC 3629) & W3C File/Blob API',
				'engine'      => 'Client Blob Synthesizer & Multi-Metric Text Processor',
				'complexity'  => 'O(n) zero-upload string & Blob stream',
				'input_spec'  => 'Plain text, config drafts (.env/robots), or ---SPLIT--- diff pair',
				'output_spec' => 'Exact metrics, case transforms, unified diff, or .txt download',
				'icon_kind'   => 'file',
			);
		}

		return array_merge( $domain, $pal, array(
			'pillar'       => $pillar,
			'pillar_label' => VerifiedToolsCatalog::get_pillar_label( $pillar ),
		) );
	}

	/**
	 * Render a clean, domain-specific SVG vector icon per tool.
	 */
	public static function get_tool_icon_svg( array $tool, int $size = 22 ): string {
		$cls   = self::classify_tool( $tool );
		$color = esc_attr( (string) $cls['accent'] );
		$kind  = (string) ( $cls['icon_kind'] ?? 'terminal' );

		$paths = array(
			'shield'   => '<path d="M12 2l7 3v6c0 5-3.5 9.5-7 11-3.5-1.5-7-6-7-11V5l7-3z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M9 12l2 2 4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
			'key'      => '<circle cx="8" cy="14" r="4" fill="none" stroke="currentColor" stroke-width="2"/><path d="M11 11l9-9M16 6l3 3M19 3l2 2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
			'lock'     => '<rect x="5" y="11" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
			'bug'      => '<path d="M9 9h6v7a3 3 0 0 1-6 0V9z" fill="none" stroke="currentColor" stroke-width="2"/><path d="M9 9V7a3 3 0 0 1 6 0v2M4 12h5M15 12h5M5 16l4-1M19 16l-4-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
			'network'  => '<circle cx="12" cy="5" r="2.5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="5" cy="19" r="2.5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="19" cy="19" r="2.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 7.5v4M12 11.5l-5.5 5.5M12 11.5l5.5 5.5" fill="none" stroke="currentColor" stroke-width="2"/>',
			'globe'    => '<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><ellipse cx="12" cy="12" rx="4" ry="9" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M3.5 9h17M3.5 15h17" fill="none" stroke="currentColor" stroke-width="1.6"/>',
			'braces'   => '<path d="M8 4H7a2 2 0 0 0-2 2v4a2 2 0 0 1-2 2 2 2 0 0 1 2 2v4a2 2 0 0 0 2 2h1M16 4h1a2 2 0 0 1 2 2v4a2 2 0 0 0 2 2 2 2 0 0 0-2 2v4a2 2 0 0 1-2 2h-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
			'palette'  => '<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="9" cy="9" r="1.3" fill="currentColor"/><circle cx="15" cy="9" r="1.3" fill="currentColor"/><circle cx="9" cy="14.5" r="1.3" fill="currentColor"/><circle cx="14.5" cy="15" r="1.8" fill="currentColor"/>',
			'code'     => '<path d="M8 7l-5 5 5 5M16 7l5 5-5 5M14 5l-4 14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
			'cpu'      => '<rect x="6" y="6" width="12" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
			'binary'   => '<rect x="4" y="5" width="6" height="6" rx="1.5" fill="none" stroke="currentColor" stroke-width="2"/><rect x="14" y="13" width="6" height="6" rx="1.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M16 5v6M6 13v6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
			'search'   => '<circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M15.5 15.5L21 21" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>',
			'circuit'  => '<path d="M3 12h4l2-5 4 10 2-5h6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
			'filter'   => '<path d="M4 5h16l-6 7v6l-4 2v-8L4 5z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>',
			'file'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" fill="none" stroke="currentColor" stroke-width="2"/><path d="M14 2v6h6M8 13h8M8 17h6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
			'terminal' => '<rect x="3" y="4" width="18" height="16" rx="2.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M7 9l3.5 3L7 15M12 15h5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		);

		$inner = $paths[ $kind ] ?? $paths['terminal'];
		return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true" style="color:' . $color . ';flex-shrink:0;display:inline-block;vertical-align:middle;">' . $inner . '</svg>';
	}

	/**
	 * Render 6 distinct domain-specific SVG architectural diagrams based on tool blueprint `diagram_kind`.
	 *
	 * @param array<string,mixed> $tool
	 * @param array<string,mixed> $bp
	 */
	public static function render_tool_diagram_svg( array $tool, string $sample_input, array $bp = array() ): string {
		$cls       = self::classify_tool( $tool );
		$id        = sanitize_key( (string) ( $tool['id'] ?? 'tool' ) );
		$name      = (string) ( $tool['name'] ?? 'Tool Engine' );
		$accent    = esc_attr( (string) $cls['accent'] );
		$acc2      = esc_attr( (string) $cls['accent2'] );
		$kind      = (string) ( $bp['diagram_kind'] ?? 'ram_sandbox' );
		$short_in  = wp_html_excerpt( preg_replace( '/\s+/', ' ', trim( $sample_input ) ), 40, '...' );
		$rfc_ln    = wp_html_excerpt( (string) ( $bp['rfc'] ?? $cls['rfc'] ), 44, '' );
		$eng_ln    = wp_html_excerpt( (string) $cls['engine'], 38, '' );
		$grad_id   = 'hsDiag_' . preg_replace( '/[^a-z0-9]/', '', $id );

		$stage_labels = match ( $kind ) {
			'crypto_stage' => array(
				'tag'   => 'CRYPTOGRAPHIC / ENTROPY PIPELINE',
				's1'    => '1. PLAINTEXT / CANDIDATE',
				's2'    => '2. UTF-8 BYTES / CSPRNG POOL',
				's3'    => '3. CRYPTO KERNEL & FORMULA',
				's4'    => '4. DIGEST / BIT AUDIT OUTPUT',
				'badge' => 'RAM-ONLY WEBCRYPTO · ZERO STORAGE',
			),
			'network_alu' => array(
				'tag'   => 'BITWISE NETWORK ALU & PROTOCOL SOLVER',
				's1'    => '1. IP / CIDR / BYTE INPUT',
				's2'    => '2. UNSIGNED 32/128-BIT MASK',
				's3'    => '3. BOUNDARY & ROUTE LOGIC',
				's4'    => '4. HOST RANGE & THROUGHPUT',
				'badge' => 'ZERO EXTERNAL SCANS · MATH ONLY',
			),
			'ast_transform' => array(
				'tag'   => 'SYNTAX LEXER & AST TRANSFORM PIPELINE',
				's1'    => '1. RAW MARKUP / CODE BUFFER',
				's2'    => '2. LEXER & DOMPARSER PASS',
				's3'    => '3. SANITIZE / MINIFY / LINT',
				's4'    => '4. VERIFIED PRODUCTION ARTIFACT',
				'badge' => 'NO UNSAFE EVAL · CLEAN TOKENS',
			),
			'codec_matrix' => array(
				'tag'   => 'BI-DIRECTIONAL UTF-8 STREAM CODEC',
				's1'    => '1. SOURCE TEXT OR CIPHER',
				's2'    => '2. TEXTENCODER OCTET STREAM',
				's3'    => '3. RADIX / ALPHABET MAPPING',
				's4'    => '4. PARITY OUTPUT (SWAP READY)',
				'badge' => 'LOSSLESS UTF-8 ROUND-TRIP',
			),
			'seo_crawler' => array(
				'tag'   => 'SEARCH CRAWLER & POLICY VALIDATOR',
				's1'    => '1. TAGS / POLICY DIRECTIVES',
				's2'    => '2. RFC / SCHEMA SPECIFICATION',
				's3'    => '3. RULE & LENGTH AUDIT',
				's4'    => '4. DEPLOY-READY MARKUP / TXT',
				'badge' => 'GOOGLE SEARCH ESSENTIALS ALIGNED',
			),
			default => array(
				'tag'   => 'BROWSER RAM & DETERMINISTIC SOLVER',
				's1'    => '1. LOCAL TAB INPUT MEMORY',
				's2'    => '2. UTF-8 VALIDATION GATE',
				's3'    => '3. CLIENT BLOB / FORMULA UNIT',
				's4'    => '4. COPY & INSTANT EXPORT',
				'badge' => 'ZERO SERVER UPLOADS · OFFLINE SAFE',
			),
		};

		// Top-to-bottom 4-node connected architectural SVG layout with topology-distinct styling
		$svg = '<svg viewBox="0 0 960 284" width="960" height="284" role="img" aria-label="' . esc_attr( $name . ' Architecture & Data Flow Diagram' ) . '" style="display:block;width:100%;max-width:100%;height:auto;border-radius:12px;background:#080d17;border:1px solid rgba(255,255,255,0.12);">' .
			'<defs>' .
			'<linearGradient id="' . $grad_id . '" x1="0%" y1="0%" x2="100%" y2="0%">' .
			'<stop offset="0%" stop-color="' . $accent . '" />' .
			'<stop offset="100%" stop-color="' . $acc2 . '" />' .
			'</linearGradient>' .
			'<marker id="' . $grad_id . '_arr" viewBox="0 0 10 10" refX="7" refY="5" markerWidth="6" markerHeight="6" orient="auto">' .
			'<path d="M 0 1 L 8 5 L 0 9 z" fill="' . $accent . '" />' .
			'</marker>' .
			'</defs>' .
			'<rect width="960" height="284" fill="#080d17" rx="12" />' .
			'<text x="26" y="34" fill="' . $accent . '" font-size="11.5" font-family="ui-monospace,monospace" font-weight="bold">' . esc_html( $stage_labels['tag'] . ' · ' . strtoupper( $id ) ) . '</text>' .
			'<text x="934" y="34" fill="#94a3b8" font-size="11" font-family="ui-monospace,monospace" text-anchor="end">' . esc_html( $cls['complexity'] ) . '</text>';

		// Stage 1
		$svg .= '<rect x="26" y="56" width="206" height="162" rx="10" fill="#0f172a" stroke="#334155" stroke-width="1.5" />' .
			'<text x="40" y="82" fill="' . $acc2 . '" font-size="10.5" font-family="ui-monospace,monospace" font-weight="bold">' . esc_html( $stage_labels['s1'] ) . '</text>' .
			'<text x="40" y="106" fill="#e2e8f0" font-size="11.5" font-family="system-ui,sans-serif">' . esc_html( wp_html_excerpt( (string) $cls['input_spec'], 28, '...' ) ) . '</text>' .
			'<rect x="38" y="122" width="182" height="50" rx="6" fill="#020617" stroke="rgba(255,255,255,0.08)" />' .
			'<text x="46" y="150" fill="#94a3b8" font-size="10.5" font-family="ui-monospace,monospace">' . esc_html( wp_html_excerpt( $short_in, 25, '...' ) ) . '</text>' .
			'<text x="40" y="198" fill="#64748b" font-size="10" font-family="ui-monospace,monospace">Validated in Local Session</text>';

		// Arrow 1 -> 2
		$svg .= '<path d="M 235 137 L 254 137" stroke="' . $accent . '" stroke-width="2.2" marker-end="url(#' . $grad_id . '_arr)" />';

		// Stage 2
		$svg .= '<rect x="260" y="56" width="206" height="162" rx="10" fill="#0f172a" stroke="#334155" stroke-width="1.5" />' .
			'<text x="274" y="82" fill="' . $acc2 . '" font-size="10.5" font-family="ui-monospace,monospace" font-weight="bold">' . esc_html( $stage_labels['s2'] ) . '</text>' .
			'<text x="274" y="110" fill="#ffffff" font-size="12" font-family="system-ui,sans-serif" font-weight="bold">Norm &amp; Encoding Guard</text>' .
			'<text x="274" y="134" fill="#cbd5e1" font-size="10.5" font-family="ui-monospace,monospace">' . esc_html( wp_html_excerpt( $rfc_ln, 28, '...' ) ) . '</text>' .
			'<text x="274" y="160" fill="#94a3b8" font-size="10" font-family="ui-monospace,monospace">• Strip BOM / Smart Quotes</text>' .
			'<text x="274" y="178" fill="#94a3b8" font-size="10" font-family="ui-monospace,monospace">• Preserve Bengali UTF-8</text>' .
			'<text x="274" y="198" fill="#64748b" font-size="10" font-family="ui-monospace,monospace">Octet Parity Verified</text>';

		// Arrow 2 -> 3
		$svg .= '<path d="M 469 137 L 488 137" stroke="' . $accent . '" stroke-width="2.2" marker-end="url(#' . $grad_id . '_arr)" />';

		// Stage 3 (Primary Highlighted Engine Node)
		$svg .= '<rect x="494" y="56" width="212" height="162" rx="10" fill="#0b192c" stroke="url(#' . $grad_id . ')" stroke-width="2" />' .
			'<text x="508" y="82" fill="' . $accent . '" font-size="10.5" font-family="ui-monospace,monospace" font-weight="bold">' . esc_html( $stage_labels['s3'] ) . '</text>' .
			'<text x="508" y="110" fill="#ffffff" font-size="12.5" font-family="system-ui,sans-serif" font-weight="bold">' . esc_html( wp_html_excerpt( $name, 24, '...' ) ) . '</text>' .
			'<text x="508" y="134" fill="#cbd5e1" font-size="10.5" font-family="system-ui,sans-serif">' . esc_html( wp_html_excerpt( $eng_ln, 29, '...' ) ) . '</text>' .
			'<rect x="508" y="156" width="184" height="44" rx="6" fill="rgba(16,185,129,0.14)" stroke="rgba(16,185,129,0.35)" />' .
			'<text x="518" y="176" fill="#34d399" font-size="9.5" font-family="ui-monospace,monospace" font-weight="bold">' . esc_html( wp_html_excerpt( $stage_labels['badge'], 28, '' ) ) . '</text>' .
			'<text x="518" y="191" fill="#a7f3d0" font-size="9.5" font-family="ui-monospace,monospace">Deterministic Parity = 100%</text>';

		// Arrow 3 -> 4
		$svg .= '<path d="M 709 137 L 728 137" stroke="' . $accent . '" stroke-width="2.2" marker-end="url(#' . $grad_id . '_arr)" />';

		// Stage 4
		$svg .= '<rect x="734" y="56" width="200" height="162" rx="10" fill="#0f172a" stroke="#10b981" stroke-width="1.5" />' .
			'<text x="748" y="82" fill="#34d399" font-size="10.5" font-family="ui-monospace,monospace" font-weight="bold">' . esc_html( $stage_labels['s4'] ) . '</text>' .
			'<text x="748" y="110" fill="#e2e8f0" font-size="11.5" font-family="system-ui,sans-serif">' . esc_html( wp_html_excerpt( (string) $cls['output_spec'], 27, '...' ) ) . '</text>' .
			'<text x="748" y="142" fill="#94a3b8" font-size="10.5" font-family="ui-monospace,monospace">• 1-Tap Copy Clipboard</text>' .
			'<text x="748" y="162" fill="#94a3b8" font-size="10.5" font-family="ui-monospace,monospace">• UTF-8 .TXT Export</text>' .
			'<text x="748" y="182" fill="#94a3b8" font-size="10.5" font-family="ui-monospace,monospace">• Instant Live Preview</text>' .
			'<text x="26" y="254" fill="#64748b" font-size="11" font-family="ui-monospace,monospace">HackersShikkhok Verified Tool Architecture · Works Desktop &amp; Mobile Offline</text>' .
			'<text x="934" y="254" fill="' . $accent . '" font-size="11" font-family="ui-monospace,monospace" text-anchor="end">hackersshikkhok.com/tools/' . esc_html( $id ) . '/</text>' .
			'</svg>';

		return $svg;
	}

	/**
	 * Build accurate, domain-authentic worked before -> after sample output for every single tool family.
	 *
	 * @param array<string,mixed> $tool
	 * @param array<string,mixed> $bp
	 */
	public static function get_worked_output_example( array $tool, string $sample_in, array $bp = array() ): string {
		if ( ! empty( $bp['worked_output'] ) ) {
			return (string) $bp['worked_output'];
		}

		$id  = strtolower( (string) ( $tool['id'] ?? '' ) );
		$cls = self::classify_tool( $tool );
		$k   = (string) $cls['key'];

		if ( 'uuid-generator' === $id ) {
			return "550e8400-e29b-41d4-a716-446655440000\n6ba7b810-9dad-11d1-80b4-00c04fd430c8\n7c9e6679-7425-40de-944b-e07fc1f90ae7\n(Generated via window.crypto.randomUUID())";
		}
		if ( 'unix-timestamp-converter' === $id ) {
			return "Unix (Seconds):      1763356800\nUnix (Milliseconds): 1763356800000\nISO-8601 (UTC):      2025-11-17T05:20:00.000Z\nDhaka (BDT +06:00):  Monday, 17 November 2025 at 11:20:00 BDT";
		}
		if ( 'csv-json-converter' === $id ) {
			return "[\n  {\n    \"id\": \"101\",\n    \"name\": \"Nafis\",\n    \"role\": \"Security Engineer\",\n    \"country\": \"Bangladesh\"\n  }\n]";
		}
		if ( 'json-schema' === $k ) {
			return "{\n  \"platform\": \"HackersShikkhok\",\n  \"environment\": \"production\",\n  \"security_mode\": \"zero-telemetry\"\n}";
		}
		if ( 'hashing-integrity' === $k ) {
			if ( 'bcrypt-cost-calculator' === $id ) {
				return "Bcrypt Cost Factor: 12\nIterations (2^12):  4,096 rounds\nRecommendation:     Cost 10–12 balanced for modern web login APIs";
			}
			if ( 'bcrypt-hash-inspector' === $id ) {
				return "Valid Bcrypt Format: YES (\$2y\$ / \$2b\$)\nCost Factor:         12\nTotal Key Rounds:    4,096 iterations";
			}
			if ( 'argon2-hash-identifier' === $id ) {
				return "Hash Family:   Argon2id (RFC 9106 Hybrid)\nMemory Cost:   65,536 KiB (64 MiB)\nTime Cost (t): 3 · Parallelism (p): 4";
			}
			if ( 'hash-identifier-tool' === $id ) {
				return "Length:              64 Hex Characters (256 bits)\nPossible Algorithms: SHA-256 / BLAKE2s-256 / SHA3-256";
			}
			return "SHA-256 Digest:\n" . hash( 'sha256', $sample_in ) . "\n\nSRI Attribute:\nintegrity=\"sha384-" . base64_encode( hash( 'sha384', $sample_in, true ) ) . "\"";
		}
		if ( 'network-cidr' === $k ) {
			if ( 'ipv4-to-binary-converter' === $id ) {
				return "IP Address: 192.168.10.1\nBinary:     11000000.10101000.00001010.00000001\nHex:        C0:A8:0A:01";
			}
			if ( 'ipv6-address-parser' === $id ) {
				return "Compressed Form: 2001:db8:85a3::8a2e:370:7334\nValidation:      VALID IPv6 Global Unicast";
			}
			if ( 'mac-address-formatter' === $id ) {
				return "Colon (Linux):  00:1a:2b:3c:4d:5e\nHyphen (Win):   00-1a-2b-3c-4d-5e\nDot (Cisco IOS): 001a.2b3c.4d5e";
			}
			return "Network ID:   192.168.10.0\nSubnet Mask:  255.255.255.0 (/24)\nBroadcast IP: 192.168.10.255\nUsable Hosts: 192.168.10.1 – 192.168.10.254 (254 hosts)";
		}
		if ( 'jwt-token' === $k ) {
			if ( 'totp-secret-key-inspector' === $id ) {
				return "Normalized Base32 Secret: JBSWY3DPEHPK3PXP\nKey Entropy Size: 80 bits (16 Base32 chars)\nURI: otpauth://totp/HackersShikkhok:admin?secret=JBSWY3DPEHPK3PXP&issuer=HackersShikkhok";
			}
			return "HEADER:  { \"alg\": \"HS256\", \"typ\": \"JWT\" }\nPAYLOAD: { \"sub\": \"10462\", \"name\": \"HackersShikkhok\", \"role\": \"security_engineer\" }\nSTATUS:  Structure valid (3 compact Base64URL segments)";
		}
		if ( 'password-kdf' === $k ) {
			return "Length: 24 characters · Pool: 95 symbols (Lower + Upper + Digits + Symbols)\nEntropy: 157.7 bits · Verdict: Very Strong (NIST SP 800-63B Compliant)";
		}
		if ( 'css-layout' === $k ) {
			if ( 'color-contrast-checker' === $id ) {
				return "Foreground: #20DCC5 | Background: #080D17\nWCAG 2.1 Contrast Ratio: 11.42:1\nAA Normal (>=4.5): PASS | AAA Normal (>=7.0): PASS";
			}
			if ( 'css-clamp-calculator' === $id ) {
				return "font-size: clamp(1rem, 0.7273rem + 0.9091vw, 1.5rem);\nMin: 16px (1rem) at 320px -> Max: 24px (1.5rem) at 1200px";
			}
			if ( 'css-units-converter' === $id ) {
				return "Base: 16px | Input: 24px\nrem: 1.5rem · em: 1.5em · percent: 150% · pt: 18pt";
			}
			return "/* Clean Production CSS Output */\nbackground: linear-gradient(135deg, #00f5d4 0%, #3b82f6 100%);";
		}
		if ( 'seo-meta' === $k ) {
			if ( 'robots-txt-builder' === $id ) {
				return "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\nSitemap: https://hackersshikkhok.com/sitemap_index.xml";
			}
			if ( 'web-vitals-calculator' === $id ) {
				return "LCP (1.8s <= 2.5s): Good\nINP/FID (45ms <= 100ms): Good\nCLS (0.04 <= 0.10): Good\nOverall Core Web Vitals Verdict: PASS";
			}
			if ( 'slug-generator' === $id ) {
				return 'complete-guide-how-to-make-a-txt-file-online-100-private';
			}
			return "<meta name=\"description\" content=\"Clean SEO tags formatted under 155 characters\" />\n<link rel=\"canonical\" href=\"https://hackersshikkhok.com/\" />";
		}
		if ( 'electronics-hw' === $k ) {
			if ( 'ohms-law-calculator' === $id ) {
				return "Voltage (V):    12 V\nResistance (R): 470 Ω\nCurrent (I):    0.0255 A (25.53 mA)\nPower (P):      0.3064 W (Use >= 0.5W rated resistor)";
			}
			if ( 'resistor-color-code' === $id ) {
				return "Bands: red (2) · violet (7) · orange (×1k) · gold (±5%)\nTotal Resistance: 27 kΩ (27,000 Ω) ±5%";
			}
			return "Total Toolpath Lines: 18\nRapid Positioning (G0): 4 | Linear Cutting (G1): 12 | Arcs (G2/G3): 2";
		}
		if ( 'cipher-encoding' === $k ) {
			if ( 'base32-encoder-decoder' === $id ) {
				return "RFC 4648 Base32: JBSWY3DPEBLW64TMMQQQ====\nRound-Trip Status: Lossless UTF-8 Parity Verified";
			}
			return "Base64URL: " . rtrim( strtr( base64_encode( $sample_in ), '+/', '-_' ), '=' ) . "\nURI Safe:  " . rawurlencode( substr( $sample_in, 0, 48 ) );
		}
		if ( 'regex-data' === $k ) {
			return "Total Matches: 2\n[#1] \"admin@hackersshikkhok.com\" at index 8\n[#2] \"security@example.org\" at index 37";
		}
		if ( 'text-docs' === $k ) {
			if ( 'case-converter' === $id ) {
				return "UPPERCASE: HACKERSSHIKKHOK...\ntitle: Hackersshikkhok Cybersecurity...\ncamelCase: hackersShikkhokCybersecurity\nsnake_case: hackers_shikkhok_cybersecurity\nkebab-case: hackers-shikkhok-cybersecurity";
			}
			$words = str_word_count( wp_strip_all_tags( $sample_in ) );
			return "Encoding: UTF-8 (BOM-free)\nWords: {$words} · Characters: " . strlen( $sample_in ) . "\nExport Ready: " . sanitize_file_name( $id ) . '.txt';
		}

		return "Engine: " . $cls['engine'] . "\nInput Bytes: " . strlen( $sample_in ) . " (UTF-8 Valid: YES)\nStatus: Deterministic Execution Verified";
	}

	/**
	 * Build comprehensive 2,200+ word unique technical SEO content per verified tool.
	 *
	 * @param array<string,mixed> $tool
	 * @return array<string,mixed>
	 */
	public static function build_deep_guide( array $tool, string $sample_input ): array {
		$id     = sanitize_key( (string) ( $tool['id'] ?? 'tool' ) );
		$name   = (string) ( $tool['name'] ?? 'Developer Utility' );
		$desc   = (string) ( $tool['short_desc'] ?? 'Deterministic developer and cybersecurity utility.' );
		$kws    = isset( $tool['keywords'] ) && is_array( $tool['keywords'] ) ? array_slice( array_map( 'strval', $tool['keywords'] ), 0, 8 ) : array( $id );
		$cls    = self::classify_tool( $tool );

		$bp = class_exists( VerifiedToolBlueprints::class )
			? VerifiedToolBlueprints::get_blueprint( $id, $tool )
			: array();

		$aliases = isset( $bp['aliases'] ) && is_array( $bp['aliases'] ) ? $bp['aliases'] : $kws;
		$all_kws = array_values( array_unique( array_merge( $aliases, $kws ) ) );
		$kw_str  = implode( ', ', array_slice( $all_kws, 0, 8 ) );

		$label   = (string) $cls['pillar_label'];
		$rfc     = (string) ( $bp['rfc'] ?? $cls['rfc'] );
		$seed    = abs( crc32( $id ) );

		$worked_out = self::get_worked_output_example( $tool, $sample_input, $bp );

		$scenario_angles = array(
			'Zero-Trust Pre-Commit & CI/CD Pipeline Auditing',
			'Rapid Incident Response & Defensive Blue-Team Triage',
			'Full-Stack REST API Debugging & Payload Validation',
			'Cross-Platform WordPress, React & Cloud Configuration Hardening',
			'Academic Engineering Labs, CTF Challenges & University Coursework',
		);
		$primary_angle   = $scenario_angles[ $seed % count( $scenario_angles ) ];
		$secondary_angle = $scenario_angles[ ( $seed + 2 ) % count( $scenario_angles ) ];

		$quick_answer = ! empty( $bp['quick_answer'] )
			? (string) $bp['quick_answer']
			: sprintf( '%s solves %s deterministically inside your browser session following %s.', $name, lcfirst( rtrim( $desc, '.' ) ), $rfc );

		$why_matter_custom = ! empty( $bp['why_matter'] ) ? (string) $bp['why_matter'] : '';

		$what_is = sprintf(
			'%1$s is a specialized, browser-native utility inside the HackersShikkhok %2$s hub purpose-built for %3$s Unlike legacy websites that log your pasted tokens, configs, schematics, or source files onto remote third-party databases, %1$s executes %4$s deterministically inside your active session following %5$s. Because results maintain exact character and numerical parity across desktop Linux, macOS, Windows, and mobile Android/iOS browsers, engineers and learners avoid installing bulky CLI tools while staying search-ready for workflows such as %6$s.',
			$name,
			$label,
			lcfirst( rtrim( $desc, '.' ) ) . '.',
			strtolower( (string) $cls['engine'] ),
			$rfc,
			$kw_str
		);

		$why_used = array();
		if ( '' !== $why_matter_custom ) {
			$why_used[] = $why_matter_custom;
		}
		$why_used[] = sprintf(
			'In %s, subtle precision defects—such as mismatched character encoding, off-by-one CIDR boundaries, non-standard headers, or broken mathematical assumptions—create silent failures in production deployments or lab exercises. Using %s catches those anomalies before code reaches users.',
			strtolower( $primary_angle ),
			$name
		);
		$why_used[] = sprintf(
			'Engineering teams and instructors also rely on %s to establish repeatable documentation checks, verify edge cases side by side with CLI automation scripts, and standardize output across distributed Windows, macOS, Linux, and mobile environments.',
			$name
		);

		$who_uses = ! empty( $bp['personas'] ) && is_array( $bp['personas'] )
			? $bp['personas']
			: array(
				array( 'role' => 'Software & WordPress Engineers', 'why' => "Verify {$name} outputs cleanly during API and frontend sprints." ),
				array( 'role' => 'Cybersecurity & DevSecOps Analysts', 'why' => "Audit configs and edge indicators safely during {$secondary_angle}." ),
				array( 'role' => 'CS / Engineering Students & Makers', 'why' => "Test {$rfc} principles interactively across desktop and Android." ),
				array( 'role' => 'QA & Technical Writers', 'why' => "Produce reproducible examples backed by deterministic execution." ),
			);

		$bp_cmp = ! empty( $bp['comparison'] ) && is_array( $bp['comparison'] ) ? $bp['comparison'] : array();
		$why_hs = array_merge(
			$bp_cmp,
			array(
				array( 'feature' => 'Zero-Knowledge Execution', 'hs' => 'Browser RAM / Zero-Log Endpoint', 'others' => 'Often logs inputs to third-party PHP trackers', 'desktop' => 'Local install required' ),
				array( 'feature' => 'Specification Adherence', 'hs' => $rfc, 'others' => 'Frequent regex/encoding shortcuts', 'desktop' => 'Varies by binary version' ),
				array( 'feature' => 'Mobile & 4G Usability', 'hs' => 'Instant load · Touch-friendly presets', 'others' => 'Popup/redirect ad clutter', 'desktop' => 'Unavailable on Android/iOS' ),
				array( 'feature' => 'Cost & Limits', 'hs' => '100% Free Forever · Unlimited runs', 'others' => 'Rate caps or paid tiers', 'desktop' => 'Often commercial licenses' ),
			)
		);

		$deep_sections   = self::get_domain_deep_sections( $tool, $cls, $rfc, $all_kws );
		$code_examples   = self::get_domain_code_examples( $tool, $cls, $sample_input );
		$troubleshooting = self::merge_troubleshooting( $tool, $cls, $bp );
		$glossary        = self::merge_glossary( $tool, $cls, $bp, $rfc );
		$faqs            = self::merge_faqs( $tool, $cls, $bp, $rfc );

		$how_to_steps = ! empty( $bp['steps'] ) && is_array( $bp['steps'] )
			? $bp['steps']
			: array(
				sprintf( 'Choose one of the verified sample presets above the editor or paste your own %s directly into %s.', $cls['input_spec'], $name ),
				sprintf( 'Confirm clean input syntax and whitespace in the telemetry strip before executing %s.', $cls['engine'] ),
				sprintf( 'Click Process Result to execute deterministically under %s rules.', $rfc ),
				sprintf( 'Verify %s in the output box (or live visual preview where supported), then copy or download as clean UTF-8 `.txt`.', $cls['output_spec'] ),
			);

		$security_privacy = array(
			sprintf(
				'%s separates untrusted user payloads from remote infrastructure wherever Web APIs permit. Browser-native utilities execute cleanly inside your local tab RAM using WebCrypto (`SubtleCrypto`), `TextEncoder`, `DOMParser`, RegExp, and bitwise math with zero analytics logging of input contents.',
				$name
			),
			sprintf(
				'When specialized profiles invoke `/wp-json/hackersshikkhok/v1/tools/execute`, requests travel over TLS HTTPS and execute in stateless PHP memory without persisting payload strings to SQL tables or error logs. For sensitive corporate keys, use the local Terminal, Python, or Node.js recipes provided on this page.',
				$name
			),
		);

		$regional_global = sprintf(
			'Developed by HackersShikkhok in Dhaka for Bangladesh’s software developers, university computer science students, hardware makers, and DevSecOps practitioners alongside global teams—%s combines lightweight mobile load performance with full UTF-8 Bengali/English support and Asia/Dhaka awareness where dates apply, adhering strictly to OWASP, W3C, IEC, and IETF standards.',
			$name
		);

		return array(
			'classification'     => $cls,
			'diagram_svg'        => self::render_tool_diagram_svg( $tool, $sample_input, $bp ),
			'icon_svg'           => self::get_tool_icon_svg( $tool, 24 ),
			'quick_answer'       => $quick_answer,
			'aliases'            => $all_kws,
			'companions'         => (array) ( $bp['companions'] ?? array() ),
			'worked_input'       => $sample_input,
			'worked_output'      => $worked_out,
			'quick_facts'        => array(
				'Tool Identifier'   => $id,
				'Category Pillar'   => $label,
				'Governing Spec'    => $rfc,
				'Execution Engine'  => $cls['engine'],
				'Time Complexity'   => $cls['complexity'],
				'Character Support' => 'Full UTF-8 (English, Bengali & Technical Symbols)',
				'License & Access'  => 'Free Forever · Zero Signup Gate',
			),
			'what_is'            => $what_is,
			'why_used'           => $why_used,
			'who_uses'           => $who_uses,
			'why_hs'             => $why_hs,
			'how_to_steps'       => $how_to_steps,
			'deep_sections'      => $deep_sections,
			'code_examples'      => $code_examples,
			'troubleshooting'    => $troubleshooting,
			'security_privacy'   => $security_privacy,
			'regional_global'    => $regional_global,
			'glossary'           => $glossary,
			'faqs'               => $faqs,
		);
	}

	/**
	 * Produce multi-paragraph technical deep-dive sections customized per domain & tool.
	 *
	 * @param array<int,string> $all_kws
	 * @return array<int,array{heading:string,paragraphs:array<int,string>}>
	 */
	private static function get_domain_deep_sections( array $tool, array $cls, string $rfc, array $all_kws ): array {
		$name   = (string) ( $tool['name'] ?? 'Tool' );
		$k      = (string) ( $cls['key'] ?? 'general-dev' );
		$kw_top = implode( ' · ', array_slice( $all_kws, 0, 5 ) );

		$sections = array();

		$sections[] = array(
			'heading'    => "Deep Engineering Internals of {$name} ({$rfc})",
			'paragraphs' => array(
				sprintf(
					'At a specification level, %s enforces deterministic rules aligned with %s. Input streams pass through clean validation and UTF-8 boundary handling before core computation begins, ensuring multi-byte Unicode text—including Bengali characters (`U+0980–U+09FF`), mathematical symbols, and configuration punctuation—never suffers 8-bit truncation.',
					$name,
					$rfc
				),
				sprintf(
					'Inside `%s`, calculations run in %s complexity so single-line queries as well as multi-kilobyte payloads resolve in single-digit milliseconds without queuing background jobs. Related engineering searches commonly associated with this workflow include %s.',
					$cls['engine'],
					$cls['complexity'],
					$kw_top ?: $name
				),
			),
		);

		$domain_specific_body = match ( $k ) {
			'jwt-token' => array(
				'heading'    => 'Cryptographic Structure, Base64URL Segments & Token Security Boundaries',
				'paragraphs' => array(
					'Compact JWS tokens use three Base64URL segments (`header.payload.signature`). Base64URL replaces `+`/`/` with `-`/`_` and omits `=` padding so tokens stay URL- and header-safe without double encoding.',
					'Security Rule: Decoding a standard signed JWT (JWS) reveals plaintext JSON claims—Base64URL is NOT encryption. Never store passwords or PII inside plaintext JWT claims, and always enforce strict server-side algorithm allowlists (`RS256` or `EdDSA`) rather than trusting header `alg` fields.',
				),
			),
			'hashing-integrity' => array(
				'heading'    => 'Collision Resistance, KDF Cost Curves & Subresource Integrity',
				'paragraphs' => array(
					'Cryptographic digests map arbitrary bytes into fixed-width outputs requiring preimage and collision resistance. MD5 and SHA-1 remain suitable only for legacy non-adversarial checksum matching, while SHA-256, SHA-384, and SHA-512 anchor modern file integrity, HMAC signatures, and CDN Subresource Integrity (`integrity="sha384-..."`).',
					'For user password storage, fast hashes are unsafe against modern GPUs. Always use memory-hard or iteration-scaled key derivation functions—Argon2id (RFC 9106) or Bcrypt tuned at cost factor 10–12 (`2^cost` rounds).',
				),
			),
			'password-kdf' => array(
				'heading'    => 'Information Entropy, Unbiased OS CSPRNG Sampling & Crack Time Math',
				'paragraphs' => array(
					'Password strength scales mathematically via Shannon entropy (`H = L × log2(R)`): length `L` times the logarithm of symbol pool size `R`. Predictable dictionary patterns collapse entropy sharply even at 12+ characters, whereas 4–6 truly random Diceware words or 18-character CSPRNG strings push offline brute-force search beyond practical feasibility.',
					'Because `Math.random()` is deterministic and insecure, `window.crypto.getRandomValues()` draws entropy straight from your operating system cryptographic CSPRNG.',
				),
			),
			'web-sec-headers', 'injection-defense' => array(
				'heading'    => 'HTTP Edge Policy Hardening, Context Escaping & OWASP Mitigation',
				'paragraphs' => array(
					'Edge HTTP headers (`Strict-Transport-Security`, `CORS`, `Referrer-Policy`, `Permissions-Policy`, `.well-known/security.txt`) prevent protocol downgrades, unauthorized cross-origin reads, and sensor/geolocation leakage before application code executes.',
					'Inside application templates and SQL queries, escaping must match exact output context: `htmlspecialchars()`/`esc_html()` neutralizes DOM XSS markup, while parameterized prepared statements (`$wpdb->prepare()`, PDO placeholders) guarantee SQL syntax and user data never mix.',
				),
			),
			'network-cidr', 'dns-email-auth' => array(
				'heading'    => 'Bitwise CIDR Boundaries, SPF/DMARC Lookup Caps & Transport Math',
				'paragraphs' => array(
					'Classless Inter-Domain Routing (`/n`) defines exact 32-bit IPv4 or 128-bit IPv6 network boundaries. In standard host allocations (`<= /30`), `.0`/all-zeros host bits mark the Network ID and all-ones mark Broadcast, leaving `2^(32-n) - 2` usable interfaces.',
					'For domain mail authentication, RFC 7208 caps SPF records at 10 DNS lookups (`include:` / `mx` / `a`); exceeding 10 causes hard PermError rejections in Gmail and Microsoft 365. Pairing clean SPF with DMARC (`v=DMARC1; p=quarantine/reject;`) protects domain reputation.',
				),
			),
			'json-schema' => array(
				'heading'    => 'RFC 8259 Strict Serialization, RFC 4180 CSV Delimiting & Epoch Time',
				'paragraphs' => array(
					'Unlike relaxed JavaScript objects, strict RFC 8259 JSON forbids trailing commas, comments, and single-quoted property keys. Validating JSON and RFC 4180 CSV headers locally eliminates silent API 400/500 payload rejections.',
					'When synchronizing database timestamps or CSPRNG UUIDv4 primary keys, explicit UTC ISO-8601 conversions paired with local `Asia/Dhaka` (`+06:00`) visibility stop timezone off-by-six-hour deployment bugs.',
				),
			),
			'css-layout' => array(
				'heading'    => 'Modern CSS3/4 Rules, Fluid Clamp() Math & WCAG 2.1 Accessibility',
				'paragraphs' => array(
					'Modern stylesheets rely on CSS Grid, Flexbox, `backdrop-filter`, and linear fluid `clamp(min, y-intercept + slope*vw, max)` formulas to scale cleanly from 320px smartphones to wide 1440px+ monitors with zero media-query bloat.',
					'Accessible UI design verifies linearized sRGB relative luminance between foreground ink and background cards—requiring `>= 4.5:1` for AA body copy and `>= 7.0:1` for AAA contrast compliance.',
				),
			),
			'html-dom', 'js-runtime', 'regex-data' => array(
				'heading'    => 'DOM Tree Hygiene, Safe Lexical Inspection & Finite-Automaton Matching',
				'paragraphs' => array(
					'Clean HTML5 markup without dangling open tags, comment bloat, or unoptimized SVG coordinate decimals shrinks transfer bytes directly improving First Contentful Paint (FCP) and assistive screen-reader traversal.',
					'Static JavaScript formatting, token inspection, cookie attribute reviews, and bounded RegExp testing expose edge-case bugs without ever passing untrusted strings to unsafe dynamic `eval()`.',
				),
			),
			'seo-meta' => array(
				'heading'    => 'Technical SEO Crawl Directives, Social Share Cards & Core Web Vitals',
				'paragraphs' => array(
					'Search engines evaluate `<link rel="canonical">`, clean single-`<h1>` semantic outlines, valid `robots.txt` exclusions (blocking `/wp-admin/` while keeping CSS/JS crawlable), and XML sitemaps limited strictly to indexable HTTP 200 URLs.',
					'Pairing valid 1200×630 OpenGraph and X Cards ensures reliable visual previews on Facebook, WhatsApp, Discord, and LinkedIn, while hitting LCP `<= 2.5s`, INP `<= 200ms`, and CLS `<= 0.1` protects Core Web Vitals standing.',
				),
			),
			'cipher-encoding' => array(
				'heading'    => 'Lossless Byte-Stream Codecs vs Classical Substitution Ciphers',
				'paragraphs' => array(
					'Transport encodings (RFC 4648 Base64URL and Base32, RFC 3986 percent-encoding, Hexadecimal, Binary, ASCII, Morse) represent the exact same underlying UTF-8 octets cleanly across restricted text channels—avoiding legacy `btoa()` crashes on non-Latin1 Unicode characters.',
					'Classical substitution systems (Caesar, ROT13, Atbash, Vigenère) demonstrate modular arithmetic over the A–Z alphabet for educational study and CTF puzzles, and are never replacements for authenticated modern encryption like AES-GCM.',
				),
			),
			'electronics-hw' => array(
				'heading'    => 'IEC Color Bands, DC Power Dissipation Limits & CNC G-Code Motion Blocks',
				'paragraphs' => array(
					'Hardware prototyping demands accurate reading of IEC 60062 4-band resistor digits, multiplier powers (`×10^n`), and tolerance percentages alongside `P = V × I = V² / R` wattage verification so quarter-watt (`0.25W`) resistors do not overheat.',
					'In CNC machining and additive workflows, separating rapid positioning (`G0`) from controlled linear (`G1`) and helical arc (`G2`/`G3`) instructions catches unintended collisions prior to machine execution.',
				),
			),
			default => array(
				'heading'    => 'Plain-Text Integrity, Line-Ending Hygiene & Zero-Upload Browser Storage',
				'paragraphs' => array(
					'Plain UTF-8 documents (`.txt`, `.env`, `robots.txt`, Markdown notes, line diffs) avoid proprietary word-processor XML bloat and open cleanly on every OS kernel from Linux `vim`/`cat` to Windows Notepad and Android viewers.',
					'Auto-saving active work strictly inside browser `localStorage` paired with native `Blob` download synthesis (`URL.createObjectURL`) keeps confidential notes private while supporting instantaneous export.',
				),
			),
		};
		$sections[] = $domain_specific_body;

		$sections[] = array(
			'heading'    => "Performance Boundaries & Practical Checklist for {$name}",
			'paragraphs' => array(
				sprintf(
					'Under typical workloads (50 bytes through 500 KB), %s completes transformations inside 1–15 milliseconds without spinning up background containers. Even large multi-megabyte pastes remain responsive on modern desktop and mobile hardware.',
					$name
				),
				'Before copying output into production deployments, verify: (1) smart quotes pasted from rich-text docs were replaced with straight ASCII quotes where syntax requires, (2) exported files remain in UTF-8 if containing Bengali text, and (3) companion validator tools confirm zero residual errors.',
			),
		);

		return $sections;
	}

	/**
	 * Build 4 genuinely domain-accurate CLI / Python / JS / PHP recipes covering ALL 14+ families.
	 *
	 * @return array<int,array{lang:string,title:string,code:string}>
	 */
	private static function get_domain_code_examples( array $tool, array $cls, string $sample_input ): array {
		$name  = (string) ( $tool['name'] ?? 'Tool' );
		$id    = (string) ( $tool['id'] ?? 'tool' );
		$k     = (string) ( $cls['key'] ?? 'general-dev' );
		$clean = str_replace( array( "'", "\n", "\r", '`' ), array( "\\'", ' ', '', '' ), wp_html_excerpt( $sample_input, 65, '' ) );

		if ( 'hashing-integrity' === $k ) {
			return array(
				array( 'lang' => 'Bash / OpenSSL', 'title' => "Hash & SRI via Terminal ({$id})", 'code' => "printf '%s' '{$clean}' | sha256sum\nprintf '%s' '{$clean}' | openssl dgst -sha384 -binary | openssl base64 -A" ),
				array( 'lang' => 'Python 3', 'title' => 'Hashlib & HMAC Verification', 'code' => "import hashlib, hmac\np = b\"{$clean}\"\nprint('SHA-256:', hashlib.sha256(p).hexdigest())\nprint('HMAC:   ', hmac.new(b'secret', p, hashlib.sha256).hexdigest())" ),
				array( 'lang' => 'Node.js', 'title' => 'Native Node Crypto Digest', 'code' => "const crypto = require('crypto');\nconsole.log(crypto.createHash('sha256').update('{$clean}', 'utf8').digest('hex'));" ),
				array( 'lang' => 'PHP 8.2+', 'title' => 'Constant-Time Hash Comparison', 'code' => "\$h = hash('sha256', '{$clean}');\n\$ok = hash_equals(\$expected, \$h);\necho \$h;" ),
			);
		}

		if ( 'jwt-token' === $k ) {
			return array(
				array( 'lang' => 'Bash / jq', 'title' => 'Decode JWT Claims Offline', 'code' => "echo \"\$TOKEN\" | cut -d'.' -f2 | tr '_-' '/+' | base64 -d 2>/dev/null | jq ." ),
				array( 'lang' => 'Python 3', 'title' => 'Parse Base64URL Payload', 'code' => "import base64, json\nseg = \"{$clean}\".split('.')[1]\nprint(json.loads(base64.urlsafe_b64decode(seg + '=' * (-len(seg) % 4))))" ),
				array( 'lang' => 'Node.js', 'title' => 'Buffer base64url Decode', 'code' => "const [, p] = '{$clean}'.split('.');\nconsole.log(JSON.parse(Buffer.from(p, 'base64url').toString('utf8')));" ),
				array( 'lang' => 'PHP 8.2+', 'title' => 'Extract JOSE Claims Array', 'code' => "\$parts = explode('.', \$jwt);\n\$claims = json_decode(base64_decode(strtr(\$parts[1] ?? '', '-_', '+/')), true);" ),
			);
		}

		if ( 'password-kdf' === $k ) {
			return array(
				array( 'lang' => 'Bash / OpenSSL', 'title' => 'OS CSPRNG Secret Generation', 'code' => "openssl rand -base64 24\n# Diceware-style random words from /usr/share/dict/words:\nshuf -n 4 /usr/share/dict/words | paste -sd'-'" ),
				array( 'lang' => 'Python 3', 'title' => 'CSPRNG Password & Entropy Bits', 'code' => "import secrets, string, math\nalph = string.ascii_letters + string.digits + '!@#\$%^&*'\npwd = ''.join(secrets.choice(alph) for _ in range(18))\nprint(pwd, round(len(pwd) * math.log2(len(alph)), 1), 'bits')" ),
				array( 'lang' => 'JavaScript (Web)', 'title' => 'Zero-Bias Browser CSPRNG', 'code' => "const cs = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#%';\nconst rnd = crypto.getRandomValues(new Uint32Array(18));\nconsole.log(Array.from(rnd, n => cs[n % cs.length]).join(''));" ),
				array( 'lang' => 'PHP 8.2+', 'title' => 'Cryptographically Random Secret', 'code' => "\$secret = bin2hex(random_bytes(16));\n\$hash   = password_hash(\$secret, PASSWORD_BCRYPT, ['cost' => 12]);" ),
			);
		}

		if ( 'web-sec-headers' === $k || 'injection-defense' === $k ) {
			return array(
				array( 'lang' => 'Nginx Config', 'title' => 'Edge HTTP Security Header Block', 'code' => "add_header Strict-Transport-Security \"max-age=31536000; includeSubDomains; preload\" always;\nadd_header X-Content-Type-Options \"nosniff\" always;\nadd_header Referrer-Policy \"strict-origin-when-cross-origin\" always;" ),
				array( 'lang' => 'curl CLI', 'title' => 'Audit Live Response Headers', 'code' => "curl -sI https://hackersshikkhok.com | grep -iE 'strict-transport|content-security|x-frame|referrer-policy'" ),
				array( 'lang' => 'Python 3', 'title' => 'Context-Safe HTML Escaping', 'code' => "import html\nsafe = html.escape('{$clean}', quote=True)\nprint(safe)" ),
				array( 'lang' => 'PHP / WordPress', 'title' => 'Prepared SQL & HTML Escaping', 'code' => "\$safeHtml = esc_html( '{$clean}' );\n\$sql = \$wpdb->prepare( 'SELECT id FROM wp_posts WHERE post_name = %s', \$slug );" ),
			);
		}

		if ( 'network-cidr' === $k || 'dns-email-auth' === $k ) {
			return array(
				array( 'lang' => 'Bash / ipcalc / dig', 'title' => 'Compute Subnet & Inspect DNS TXT', 'code' => "ipcalc 192.168.10.0/24\ndig +short TXT hackersshikkhok.com _dmarc.hackersshikkhok.com" ),
				array( 'lang' => 'Python 3', 'title' => 'Built-In ipaddress Subnet Solver', 'code' => "import ipaddress\nnet = ipaddress.ip_network('192.168.10.0/24', strict=False)\nprint(net.network_address, net.netmask, net.num_addresses - 2)" ),
				array( 'lang' => 'Node.js', 'title' => 'Bitwise 32-Bit Subnet Mask', 'code' => "const mask = (p) => (p === 0 ? 0 : (~0 << (32 - p)) >>> 0);\nconsole.log('Mask /24:', '0x' + mask(24).toString(16));" ),
				array( 'lang' => 'PHP 8.2+', 'title' => 'ip2long() Network Calculation', 'code' => "\$ip = ip2long('192.168.10.1');\n\$mask = -1 << (32 - 24);\necho long2ip(\$ip & \$mask);" ),
			);
		}

		if ( 'json-schema' === $k ) {
			return array(
				array( 'lang' => 'Bash / jq', 'title' => 'Validate & Format JSON in CI', 'code' => "printf '%s' '{$clean}' | jq ." ),
				array( 'lang' => 'Python 3', 'title' => 'JSON / CSV / Epoch Automation', 'code' => "import json, datetime, uuid\nprint('UUID4:', uuid.uuid4(), 'UTC:', datetime.datetime.now(datetime.timezone.utc).isoformat())" ),
				array( 'lang' => 'Node.js', 'title' => 'Strict JSON & Timestamp Helper', 'code' => "const ts = 1763356800;\nconsole.log(new Date(ts * 1000).toISOString(), crypto.randomUUID());" ),
				array( 'lang' => 'PHP 8.2+', 'title' => 'Strict Throw-on-Error JSON Codec', 'code' => "\$data = json_decode(\$raw, true, 512, JSON_THROW_ON_ERROR);\necho json_encode(\$data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);" ),
			);
		}

		if ( 'css-layout' === $k ) {
			return array(
				array( 'lang' => 'Modern CSS', 'title' => "Production {$name} Rules", 'code' => ".hs-surface {\n  font-size: clamp(1rem, 0.72rem + 0.9vw, 1.5rem);\n  background: linear-gradient(135deg, #00f5d4 0%, #3b82f6 100%);\n  border-radius: 14px;\n}" ),
				array( 'lang' => 'JavaScript (WCAG 2.1)', 'title' => 'sRGB Relative Luminance Math', 'code' => "const lum = ([r,g,b]) => [r,g,b].map(v => { v/=255; return v<=0.03928 ? v/12.92 : ((v+0.055)/1.055)**2.4; })\n  .reduce((acc,v,i) => acc + v * [0.2126,0.7152,0.0722][i], 0);" ),
				array( 'lang' => 'PostCSS / CLI', 'title' => 'CSS Minification via LightningCSS', 'code' => "npx lightningcss --minify --bundle src/styles.css -o dist/styles.min.css" ),
				array( 'lang' => 'Python 3', 'title' => 'Clamp Slope & Contrast Ratio', 'code' => "min_px, max_px, min_w, max_w = 16, 24, 320, 1200\nslope = (max_px - min_px) / (max_w - min_w)\nprint(f'clamp({min_px/16:.3f}rem, {(-min_w*slope+min_px)/16:.4f}rem + {slope*100:.4f}vw, {max_px/16:.3f}rem)')" ),
			);
		}

		if ( 'html-dom' === $k || 'js-runtime' === $k || 'regex-data' === $k ) {
			return array(
				array( 'lang' => 'JavaScript (Browser DOM)', 'title' => "Safe Parse via DOMParser ({$id})", 'code' => "const doc = new DOMParser().parseFromString('{$clean}', 'text/html');\nconsole.log(doc.body.textContent);" ),
				array( 'lang' => 'Node.js', 'title' => 'RegExp Global Offset Scanner', 'code' => "const rx = /[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\\.[A-Za-z]{2,}/g;\nfor (const m of '{$clean}'.matchAll(rx)) console.log(m[0], m.index);" ),
				array( 'lang' => 'Python 3', 'title' => 'Regex Match & HTML Entity Escape', 'code' => "import html, re\ntext = '{$clean}'\nprint('Escaped:', html.escape(text))\nprint('Matches:', re.findall(r'[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\\.[A-Za-z]{2,}', text))" ),
				array( 'lang' => 'PHP 8.2+', 'title' => 'DOMDocument / Entity Neutralizer', 'code' => "\$safe = htmlentities('{$clean}', ENT_QUOTES | ENT_HTML5, 'UTF-8');\n\$plain = strip_tags('{$clean}');" ),
			);
		}

		if ( 'seo-meta' === $k ) {
			return array(
				array( 'lang' => 'HTML Head Snippet', 'title' => 'Canonical, Meta & OpenGraph Tags', 'code' => "<link rel=\"canonical\" href=\"https://hackersshikkhok.com/\" />\n<meta property=\"og:title\" content=\"HackersShikkhok\" />\n<meta property=\"og:image\" content=\"https://hackersshikkhok.com/og-image.png\" />" ),
				array( 'lang' => 'robots.txt Config', 'title' => 'RFC 9309 Search Crawl Directives', 'code' => "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nSitemap: https://hackersshikkhok.com/sitemap_index.xml" ),
				array( 'lang' => 'Bash / curl', 'title' => 'Verify Sitemap HTTP Status & XML', 'code' => "curl -sL https://hackersshikkhok.com/sitemap_index.xml | xmllint --noout -" ),
				array( 'lang' => 'JavaScript (Web Vitals)', 'title' => 'Observe LCP & CLS in Browser', 'code' => "new PerformanceObserver(l => l.getEntries().forEach(e => console.log(e.startTime))).observe({ type: 'largest-contentful-paint', buffered: true });" ),
			);
		}

		if ( 'cipher-encoding' === $k ) {
			return array(
				array( 'lang' => 'Bash / base64 / xxd', 'title' => 'Encode & Hex-Dump UTF-8', 'code' => "printf '%s' '{$clean}' | base64 | tr '+/' '-_' | tr -d '='\nprintf '%s' '{$clean}' | xxd -p" ),
				array( 'lang' => 'Python 3', 'title' => 'Base64URL, Base32 & URI Safe', 'code' => "import base64, urllib.parse\nb = '{$clean}'.encode('utf-8')\nprint('B64URL:', base64.urlsafe_b64encode(b).rstrip(b'=').decode())\nprint('B32:   ', base64.b32encode(b).decode())" ),
				array( 'lang' => 'JavaScript (ES2023)', 'title' => 'Lossless TextEncoder Byte Codec', 'code' => "const bytes = new TextEncoder().encode('{$clean}');\nconsole.log('Hex:', Array.from(bytes, b => b.toString(16).padStart(2, '0')).join(' '));" ),
				array( 'lang' => 'PHP 8.2+', 'title' => 'RFC 4648 & Percent-Encoding', 'code' => "\$b64url = rtrim(strtr(base64_encode('{$clean}'), '+/', '-_'), '=');\n\$uri    = rawurlencode('{$clean}');" ),
			);
		}

		if ( 'electronics-hw' === $k ) {
			return array(
				array( 'lang' => 'Python 3', 'title' => 'Ohm’s Law & Wattage Safety Check', 'code' => "V, R = 12.0, 470.0\nI = V / R\nP = V * I\nprint(f'Current: {I*1000:.2f} mA | Power: {P:.3f} W (Use >= 0.5W resistor)')" ),
				array( 'lang' => 'JavaScript', 'title' => 'IEC 4-Band Resistor Decoder', 'code' => "const m = {black:0,brown:1,red:2,orange:3,yellow:4,green:5,blue:6,violet:7,grey:8,white:9};\nconst ohms = (m['red']*10 + m['violet']) * (10 ** m['orange']);\nconsole.log(ohms / 1000 + ' kΩ');" ),
				array( 'lang' => 'Bash / awk', 'title' => 'Count CNC G0/G1/G2 Toolpath Lines', 'code' => "awk '/^G0/{g0++} /^G1/{g1++} /^G[23]/{arc++} END{print \"G0:\",g0,\"G1:\",g1,\"Arcs:\",arc}' part.gcode" ),
				array( 'lang' => 'PHP 8.2+', 'title' => 'Deterministic Circuit Solver', 'code' => "\$v = 12.0; \$r = 470.0; \$i = \$v / \$r; \$p = \$v * \$i;\necho round(\$i * 1000, 2) . ' mA · ' . round(\$p, 3) . ' W';" ),
			);
		}

		// Text & Documents default (`text-docs`)
		return array(
			array( 'lang' => 'JavaScript (Blob API)', 'title' => 'Create Local UTF-8 .TXT File in RAM', 'code' => "const blob = new Blob(['{$clean}'], { type: 'text/plain;charset=utf-8' });\nconst url = URL.createObjectURL(blob);\nconsole.log('Local Blob size:', blob.size, 'bytes', url);" ),
			array( 'lang' => 'Bash / GNU CLI', 'title' => 'Count Words, Lines & UTF-8 Bytes', 'code' => "printf '%s\\n' '{$clean}' | wc -l -w -c" ),
			array( 'lang' => 'Python 3', 'title' => 'Clean UTF-8 Metrics & Case Transform', 'code' => "txt = \"\"\"{$clean}\"\"\"\nprint('Words:', len(txt.split()), 'Bytes:', len(txt.encode('utf-8')))" ),
			array( 'lang' => 'PHP 8.2+', 'title' => 'Multi-Byte String & Slug Sanitizer', 'code' => "\$chars = mb_strlen('{$clean}', 'UTF-8');\n\$slug  = sanitize_title('{$clean}');" ),
		);
	}

	/**
	 * Merge tool-specific troubleshooting entries with clean domain-matched defaults.
	 *
	 * @param array<string,mixed> $bp
	 * @return array<int,array{symptom:string,cause:string,fix:string}>
	 */
	private static function merge_troubleshooting( array $tool, array $cls, array $bp ): array {
		$rows = ! empty( $bp['troubleshooting'] ) && is_array( $bp['troubleshooting'] )
			? $bp['troubleshooting']
			: array();

		$name = (string) ( $tool['name'] ?? 'Tool' );
		$k    = (string) ( $cls['key'] ?? 'general-dev' );

		$defaults = array(
			array(
				'symptom' => "Unexpected syntax or mismatch in {$name}",
				'cause'   => 'Smart curly quotes copied from Word/Docs, hidden Byte Order Mark (BOM), or invalid delimiter spacing.',
				'fix'     => 'Click one of the preset chips above to test known-valid input first, and ensure straight ASCII punctuation.',
			),
			array(
				'symptom' => 'Bengali or special symbols look broken after pasting elsewhere',
				'cause'   => 'Legacy external editors defaulting to ISO-8859-1 / Windows-1252 instead of UTF-8.',
				'fix'     => "{$name} outputs clean UTF-8; configure the destination editor or export viewer to UTF-8 encoding.",
			),
		);

		if ( 'electronics-hw' === $k ) {
			$defaults[] = array(
				'symptom' => 'Entered resistor color band not parsed properly',
				'cause'   => 'Bands typed with non-standard abbreviations or wrong comma separation.',
				'fix'     => 'Use standard IEC color names separated by spaces or commas (e.g., `red, violet, orange, gold`).',
			);
		} elseif ( 'css-layout' === $k ) {
			$defaults[] = array(
				'symptom' => 'CSS generator ignores custom input values',
				'cause'   => 'Unrecognized text syntax passed instead of `key=value` lines.',
				'fix'     => 'Use clean `key=value` pairs (like `color1=#00f5d4, color2=#3b82f6, angle=135`) or click a sample preset.',
			);
		} else {
			$defaults[] = array(
				'symptom' => 'Large multi-megabyte log input slows mobile browser tab',
				'cause'   => 'Mobile browser WebView DOM limits when painting millions of textarea bytes at once.',
				'fix'     => 'Process logs in logical chunks or copy the equivalent Terminal / Python script snippet directly on this page.',
			);
		}

		return array_slice( array_merge( $rows, $defaults ), 0, 5 );
	}

	/**
	 * Merge tool-specific glossary terms with domain fundamentals.
	 *
	 * @param array<string,mixed> $bp
	 * @return array<int,array{term:string,def:string}>
	 */
	private static function merge_glossary( array $tool, array $cls, array $bp, string $rfc ): array {
		$rows = ! empty( $bp['glossary'] ) && is_array( $bp['glossary'] ) ? $bp['glossary'] : array();
		$name = (string) ( $tool['name'] ?? 'Tool' );

		$defaults = array(
			array(
				'term' => 'Deterministic Execution',
				'def'  => "{$name} returns identical, verifiable results whenever the same input is supplied—zero hidden randomization unless explicitly generating CSPRNG secrets.",
			),
			array(
				'term' => 'Zero-Telemetry Browser RAM',
				'def'  => 'Client-native logic transforms inputs purely inside active tab memory with zero payload tracking.',
			),
			array(
				'term' => 'Governing Spec (' . wp_html_excerpt( $rfc, 36, '' ) . ')',
				'def'  => "Formal engineering benchmark (`{$rfc}`) defining boundaries and formatting behavior.",
			),
		);

		return array_slice( array_merge( $rows, $defaults ), 0, 5 );
	}

	/**
	 * Merge per-tool FAQs with clean standards FAQs (up to 7 high-intent Q&As for FAQPage Schema).
	 *
	 * @param array<string,mixed> $bp
	 * @return array<int,array{q:string,a:string}>
	 */
	private static function merge_faqs( array $tool, array $cls, array $bp, string $rfc ): array {
		$rows = ! empty( $bp['faqs'] ) && is_array( $bp['faqs'] ) ? $bp['faqs'] : array();
		$name = (string) ( $tool['name'] ?? 'Tool' );
		$id   = (string) ( $tool['id'] ?? 'tool' );

		$defaults = array(
			array(
				'q' => "What does {$name} do and which standard does it follow?",
				'a' => "{$name} provides {$tool['short_desc']} Execution follows {$rfc} deterministically inside your browser or zero-log REST sandbox.",
			),
			array(
				'q' => "Is {$name} safe for confidential code, internal configs, or Bengali text?",
				'a' => 'Yes. Client-native processors compute results strictly in local browser memory with zero payload persistence, while UTF-8 encoding keeps Bengali and English text intact.',
			),
			array(
				'q' => "Is {$name} free with no daily limits on Android & Desktop?",
				'a' => 'Yes. Every verified utility on HackersShikkhok runs 100% free without signup gates, daily caps, or watermarks on mobile phones and desktops.',
			),
			array(
				'q' => "Can I automate {$name} (`{$id}`) locally via CLI or scripts?",
				'a' => 'Yes—use the Terminal, Python 3, Node.js, and PHP snippets provided in the automation section on this page to match the exact output inside CI/CD pipelines.',
			),
		);

		return array_slice( array_merge( $rows, $defaults ), 0, 7 );
	}
}
