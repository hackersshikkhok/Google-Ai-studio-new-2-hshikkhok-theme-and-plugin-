<?php
/**
 * Slim Light/Dark Responsive Voice-Input Command Search Box Template Part
 * Supports 'below_header', 'top_inline', and 'home_card' modes without duplicate DOM IDs.
 *
 * @var array<string,mixed> $args
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$raw_mode    = (string) ( $args['mode'] ?? 'below_header' );
$search_mode = in_array( $raw_mode, array( 'top_inline', 'home_card', 'below_header' ), true ) ? $raw_mode : 'below_header';
$wrap_class  = 'hs-search-box-wrapper';
if ( 'top_inline' === $search_mode ) {
    $wrap_class .= ' hs-search-box-wrapper--inline';
} elseif ( 'home_card' === $search_mode ) {
    $wrap_class .= ' hs-search-box-wrapper--home';
}
$placeholder = 'top_inline' === $search_mode
    ? 'Search HackerShikkhok...'
    : 'Search tools, articles, courses, Q&A...';
$input_id    = wp_unique_id( 'hs-sb-input-' );
$listbox_id  = wp_unique_id( 'hs-sb-list-' );
$instant_url = rest_url( 'hackersshikkhok/v1/search/instant' );
?>
<div class="<?php echo esc_attr( $wrap_class ); ?>" data-hs-search-box data-instant-endpoint="<?php echo esc_url( $instant_url ); ?>">
    <form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" class="hs-search-form" autocomplete="off">
        <span class="hs-search-icon" aria-hidden="true">🔍</span>

        <input
            id="<?php echo esc_attr( $input_id ); ?>"
            type="search"
            name="s"
            value="<?php echo esc_attr( get_search_query() ); ?>"
            placeholder="<?php echo esc_attr( $placeholder ); ?>"
            class="hs-search-input"
            aria-label="Search site"
            aria-autocomplete="list"
            aria-controls="<?php echo esc_attr( $listbox_id ); ?>"
            aria-expanded="false"
        />

        <button
            type="button"
            class="hs-speaker-btn hs-voice-mic-btn"
            title="Voice Search (Speak to search)"
            aria-label="Voice Search"
            aria-pressed="false"
        >
            <svg class="hs-voice-mic-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path>
                <path d="M19 10v2a7 7 0 0 1-14 0v-2"></path>
                <line x1="12" y1="19" x2="12" y2="23"></line>
                <line x1="8" y1="23" x2="16" y2="23"></line>
            </svg>
            <span class="hs-soundwave" aria-hidden="true">
                <span class="hs-bar-w"></span>
                <span class="hs-bar-w"></span>
                <span class="hs-bar-w"></span>
            </span>
        </button>

        <button type="submit" class="hs-search-submit-btn hs-tap-red">
            Search
        </button>
    </form>
    <div id="<?php echo esc_attr( $listbox_id ); ?>" class="hs-search-autocomplete" role="listbox" aria-label="Instant search suggestions" hidden></div>
</div>

<?php if ( empty( $GLOBALS['hs_search_voice_js_loaded'] ) ) :
    $GLOBALS['hs_search_voice_js_loaded'] = true;
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var boxes = document.querySelectorAll('[data-hs-search-box]');
    if (!boxes.length) return;
    var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;

    function escHtml(str) {
        var d = document.createElement('div');
        d.textContent = str == null ? '' : String(str);
        return d.innerHTML;
    }

    var groupMeta = {
        tools: 'Verified Tools',
        categories: 'Categories',
        courses: 'Academy Courses',
        articles: 'Articles & Tutorials',
        news_reviews: 'News & Reviews',
        qa: 'Q&A Forum'
    };

    boxes.forEach(function(box) {
        var micBtn = box.querySelector('.hs-voice-mic-btn');
        var soundwave = box.querySelector('.hs-soundwave');
        var searchInput = box.querySelector('.hs-search-input');
        var searchForm = box.querySelector('.hs-search-form');
        var dropdown = box.querySelector('.hs-search-autocomplete');
        var endpoint = box.getAttribute('data-instant-endpoint') || '';
        if (!searchInput || !searchForm) return;
        var defaultPlaceholder = searchInput.getAttribute('placeholder') || 'Search...';

        // 1. Live Omnibox Instant Autocomplete
        if (dropdown && endpoint) {
            var debounceTimer = null;
            var activeIdx = -1;
            var reqCounter = 0;

            function closeDropdown() {
                dropdown.hidden = true;
                dropdown.innerHTML = '';
                activeIdx = -1;
                searchInput.setAttribute('aria-expanded', 'false');
            }

            function renderSuggestions(data) {
                var groups = (data && data.groups) ? data.groups : {};
                var html = '';
                var totalShown = 0;

                Object.keys(groupMeta).forEach(function(gKey) {
                    var items = Array.isArray(groups[gKey]) ? groups[gKey] : [];
                    if (!items.length) return;
                    html += '<div class="hs-ac-group"><div class="hs-ac-group-title">' + escHtml(groupMeta[gKey]) + '</div>';
                    items.slice(0, 4).forEach(function(it) {
                        totalShown++;
                        html += '<a href="' + escHtml(it.url) + '" class="hs-ac-item" role="option" data-ac-idx="' + (totalShown - 1) + '">' +
                            '<span class="hs-ac-ico" aria-hidden="true">' + escHtml(it.icon || '⚡') + '</span>' +
                            '<span class="hs-ac-main">' +
                                '<span class="hs-ac-title">' + escHtml(it.title) + '</span>' +
                                '<span class="hs-ac-sub">' + escHtml(it.sub || '') + '</span>' +
                            '</span>' +
                            '<span class="hs-ac-badge">' + escHtml(it.badge || '') + '</span>' +
                        '</a>';
                    });
                    html += '</div>';
                });

                if (totalShown === 0) {
                    var qVal = searchInput.value.trim();
                    if (!qVal) {
                        closeDropdown();
                        return;
                    }
                    html = '<div class="hs-ac-empty">No instant matches for &ldquo;' + escHtml(qVal) + '&rdquo;. Press Enter to search all posts.</div>';
                } else if (data && data.all_url) {
                    html += '<a href="' + escHtml(data.all_url) + '" class="hs-ac-footer-link" role="option">View all results for &ldquo;' + escHtml(searchInput.value.trim()) + '&rdquo; &rarr;</a>';
                }

                dropdown.innerHTML = html;
                dropdown.hidden = false;
                activeIdx = -1;
                searchInput.setAttribute('aria-expanded', 'true');
            }

            function fetchSuggestions(query) {
                var myId = ++reqCounter;
                var url = endpoint + '?q=' + encodeURIComponent(query) + '&limit=5';
                fetch(url)
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (myId !== reqCounter) return;
                        renderSuggestions(data);
                    })
                    .catch(function() {
                        if (myId === reqCounter) closeDropdown();
                    });
            }

            searchInput.addEventListener('input', function() {
                var q = searchInput.value.trim();
                clearTimeout(debounceTimer);
                if (q.length < 1) {
                    closeDropdown();
                    return;
                }
                debounceTimer = setTimeout(function() {
                    fetchSuggestions(q);
                }, 180);
            });

            searchInput.addEventListener('keydown', function(e) {
                if (dropdown.hidden) return;
                var opts = Array.from(dropdown.querySelectorAll('.hs-ac-item, .hs-ac-footer-link'));
                if (!opts.length) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    activeIdx = (activeIdx + 1) % opts.length;
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    activeIdx = (activeIdx - 1 + opts.length) % opts.length;
                } else if (e.key === 'Escape') {
                    closeDropdown();
                    return;
                } else if (e.key === 'Enter' && activeIdx >= 0 && opts[activeIdx]) {
                    e.preventDefault();
                    window.location.href = opts[activeIdx].getAttribute('href');
                    return;
                } else {
                    return;
                }

                opts.forEach(function(el, i) {
                    var on = (i === activeIdx);
                    el.classList.toggle('is-active', on);
                    el.setAttribute('aria-selected', on ? 'true' : 'false');
                });
            });

            document.addEventListener('click', function(e) {
                if (!box.contains(e.target)) {
                    closeDropdown();
                }
            });
        }

        // 2. Voice Input Mic Support
        if (!micBtn) return;
        if (!SpeechRec) {
            micBtn.addEventListener('click', function() {
                searchInput.focus();
                searchInput.placeholder = 'Voice input not supported in this browser. Type here...';
                setTimeout(function() { searchInput.placeholder = defaultPlaceholder; }, 2600);
            });
            return;
        }

        var recognition = null;
        var isListening = false;

        function stopListeningState() {
            isListening = false;
            micBtn.classList.remove('is-speaking');
            micBtn.setAttribute('aria-pressed', 'false');
            if (soundwave) soundwave.classList.remove('is-playing');
            searchInput.placeholder = defaultPlaceholder;
        }

        micBtn.addEventListener('click', function() {
            if (isListening && recognition) {
                recognition.stop();
                stopListeningState();
                return;
            }
            try {
                recognition = new SpeechRec();
                recognition.lang = 'en-US';
                recognition.interimResults = true;
                recognition.maxAlternatives = 1;

                recognition.onstart = function() {
                    isListening = true;
                    micBtn.classList.add('is-speaking');
                    micBtn.setAttribute('aria-pressed', 'true');
                    if (soundwave) soundwave.classList.add('is-playing');
                    searchInput.placeholder = 'Listening... Speak now';
                    searchInput.focus();
                };

                recognition.onresult = function(event) {
                    var transcript = '';
                    for (var i = event.resultIndex; i < event.results.length; i++) {
                        transcript += event.results[i][0].transcript;
                    }
                    searchInput.value = transcript.trim();
                    if (event.results[event.results.length - 1].isFinal && searchInput.value !== '') {
                        stopListeningState();
                        searchForm.submit();
                    }
                };

                recognition.onerror = stopListeningState;
                recognition.onend = stopListeningState;
                recognition.start();
            } catch (err) {
                stopListeningState();
            }
        });
    });
});
</script>
<?php endif; ?>

