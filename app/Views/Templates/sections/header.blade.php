<title>@dispatchFilter('page_title', $sitename)</title>

<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="requestId" content="{{ \Illuminate\Support\Str::random(4) }}">
<meta name="description" content="{{ $sitename }}">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-touch-fullscreen" content="yes">
<meta name="theme-color" content="{{ $primaryColor }}">
<meta name="color-scheme" content="{{ $themeColorMode }}">
<meta name="theme" content="{{ $theme }}">
<meta name="identifier-URL" content="{!! BASE_URL !!}">
<meta name="leantime-version" content="{{ $version }}">

@dispatchEvent('afterMetaTags')

<link rel="shortcut icon" href="{!! BASE_URL !!}/dist/images/favicon.png"/>
<link rel="apple-touch-icon" href="{!! BASE_URL !!}/dist/images/apple-touch-icon.png">

@php
    // Cache-buster: the filenames only change per app version, so rebuilds of
    // the SAME version were served stale from browser cache (no query hash in
    // the mix manifest — core mix does not version() the css). The bundle's
    // mtime changes on every build, which busts exactly when needed.
    $mainCssPath = APP_ROOT.'/public/dist/css/main.'.$version.'.min.css';
    $cssBust = is_file($mainCssPath) ? filemtime($mainCssPath) : $version;
@endphp
<link rel="stylesheet" href="{!! BASE_URL !!}/dist/css/main.{!! $version !!}.min.css?v={!! $cssBust !!}"/>
<link rel="stylesheet" href="{!! BASE_URL !!}/dist/css/app.{!! $version !!}.min.css?v={!! $cssBust !!}"/>
@if($tpl->needsComponent('tiptap'))
<link rel="stylesheet" href="{!! BASE_URL !!}/dist/css/tiptap-editor.{!! $version !!}.min.css?v={!! $cssBust !!}"/>
<link rel="stylesheet" href="{!! BASE_URL !!}/dist/css/katex.min.css?v={!! $cssBust !!}"/>
@endif

@dispatchEvent('afterLinkTags')

<script src="{!! BASE_URL !!}/api/i18n?v={!! $version !!}"></script>

<script src="{!! BASE_URL !!}/dist/js/compiled-htmx.{!! $version !!}.min.js"></script>
<script src="{!! BASE_URL !!}/dist/js/compiled-htmx-extensions.{!! $version !!}.min.js"></script>

<!-- libs -->
<script src="{!! BASE_URL !!}/dist/js/compiled-frameworks.{!! $version !!}.min.js"></script>
<script src="{!! BASE_URL !!}/dist/js/compiled-framework-plugins.{!! $version !!}.min.js"></script>
<script src="{!! BASE_URL !!}/dist/js/compiled-global-component.{!! $version !!}.min.js"></script>
{{-- Feature-component libraries are leaf bundles used only inside controller
     functions that run on/after DOMContentLoaded (e.g. initCalendar()), never at
     module-load. Deferring them keeps these heavy bundles (the tiptap editor alone
     is ~6.8MB) from blocking first render; deferred scripts still execute before
     DOMContentLoaded, so the init handlers find them ready. --}}
@if($tpl->needsComponent('calendar'))
<script defer src="{!! BASE_URL !!}/dist/js/compiled-calendar-component.{!! $version !!}.min.js"></script>
@endif
@if($tpl->needsComponent('table'))
<script defer src="{!! BASE_URL !!}/dist/js/compiled-table-component.{!! $version !!}.min.js"></script>
@endif
@if($tpl->needsComponent('tiptap'))
{{-- The editor bundles are by far the heaviest assets and most pages never
     mount an editor without user interaction. This stub loads them on demand:
     the first time an editor mount point exists in the DOM (page load, HTMX
     swap, or modal open) or an init method is called for one. --}}
<script>
(function () {
    var w = window;
    w.leantime = w.leantime || {};
    var URLS = [
        "{!! BASE_URL !!}/dist/js/compiled-tiptap-toolbar.{!! $version !!}.min.js",
        "{!! BASE_URL !!}/dist/js/compiled-diagram-component.{!! $version !!}.min.js",
        "{!! BASE_URL !!}/dist/js/compiled-tiptap-editor.{!! $version !!}.min.js"
    ];
    var MOUNT_SEL = 'textarea.tiptapComplex, textarea.tiptapSimple, textarea.tiptapNotes, [data-tiptap-editor]';
    var loading = null;
    var pendingRegistrations = [];

    function load() {
        if (loading) { return loading; }
        loading = new Promise(function (resolve, reject) {
            (function next(i) {
                if (i >= URLS.length) {
                    var real = w.leantime.tiptapController;
                    pendingRegistrations.forEach(function (r) { real[r.method].apply(real, r.args); });
                    pendingRegistrations = [];
                    return resolve(real);
                }
                var s = document.createElement('script');
                s.src = URLS[i];
                s.onload = function () { next(i + 1); };
                s.onerror = reject;
                document.head.appendChild(s);
            })(0);
        });
        return loading;
    }

    // Calls an init method on the real controller once loaded. Only triggers
    // the download when a matching mount point actually exists.
    function scanProxy(method, selector) {
        return function () {
            var args = arguments;
            var container = (args[0] && args[0].querySelectorAll) ? args[0] : document;
            if (!container.querySelector(selector)) { return []; }
            load().then(function (real) { real[method].apply(real, args); });
            return [];
        };
    }

    // Direct init on an element/selector: always load.
    function directProxy(method) {
        return function () {
            var args = arguments;
            load().then(function (real) { real[method].apply(real, args); });
            return null;
        };
    }

    // Registrations (from plugins) are queued without forcing a download.
    function queueProxy(method) {
        return function () {
            pendingRegistrations.push({ method: method, args: arguments });
        };
    }

    var stub = {
        __lazyStub: true,
        load: load,
        registry: {
            get: function () { return null; },
            getById: function () { return null; },
            destroy: function () { return false; },
            destroyAll: function () { return 0; },
            destroyWithin: function () { return 0; }
        },
        initEditors: scanProxy('initEditors', MOUNT_SEL),
        initComplexEditor: scanProxy('initComplexEditor', 'textarea.tiptapComplex'),
        initSimpleEditor: scanProxy('initSimpleEditor', 'textarea.tiptapSimple'),
        initNotesEditor: scanProxy('initNotesEditor', 'textarea.tiptapNotes'),
        initComplex: directProxy('initComplex'),
        initSimple: directProxy('initSimple'),
        initNotes: directProxy('initNotes'),
        initInline: directProxy('initInline'),
        getEditor: function () { return null; },
        destroyAll: function () { return 0; },
        registerExtension: queueProxy('registerExtension'),
        registerSlashCommand: queueProxy('registerSlashCommand'),
        registerToolbarButton: queueProxy('registerToolbarButton'),
        getSlashCommands: function () { return new Map(); },
        getToolbarButtons: function () { return new Map(); }
    };

    w.leantime.tiptapController = stub;
    w.leantime.editorController = stub;

    function checkForMounts(root) {
        var scope = (root && root.querySelector) ? root : document;
        if (scope.querySelector(MOUNT_SEL) || document.querySelector(MOUNT_SEL)) {
            load().then(function (real) { real.initEditors(document); });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { checkForMounts(document); });
    } else {
        checkForMounts(document);
    }
    document.addEventListener('htmx:afterSwap', function (event) {
        if (w.leantime.tiptapController.__lazyStub) { checkForMounts(event.detail && event.detail.target); }
    });
})();
</script>
@endif
@if($tpl->needsComponent('gantt'))
<script defer src="{!! BASE_URL !!}/dist/js/compiled-gantt-component.{!! $version !!}.min.js"></script>
@endif
@if($tpl->needsComponent('chart'))
<script defer src="{!! BASE_URL !!}/dist/js/compiled-chart-component.{!! $version !!}.min.js"></script>
@endif

@dispatchEvent('afterScriptLibTags')

<!-- app -->
<script src="{!! BASE_URL !!}/dist/js/compiled-app.{!! $version !!}.min.js"></script>
@dispatchEvent('afterMainScriptTag')

<!--
//For future file based ref js loading
<script src="{!! BASE_URL !!}/dist/js/{{ ucwords(\Leantime\Core\Controller\Frontcontroller::getModuleName()) }}/Js/{{ \Leantime\Core\Controller\Frontcontroller::getModuleName() }}Controller.js"></script>
-->

<!-- theme & custom -->
@foreach ($themeScripts as $script)
    <script src="{!! $script !!}"></script>
@endforeach

@foreach ($themeStyles as $style)
    <link rel="stylesheet" @isset($style['id']) id="{{{ $style['id'] }}}" @endisset href="{!! $style['url'] !!}"/>
@endforeach

@dispatchEvent('afterScriptsAndStyles')

<!-- Replace main theme colors -->
@php
    // The nav bar sets white controls on the accent gradient. A light accent is
    // a mid-tone that fails WCAG AA for white text; detect that per-theme and
    // enable a dark scrim only then, so dark-accent themes stay fully vivid.
    $navNeedsScrim = false;
    foreach ($accents as $accentColor) {
        // No usable accent value here — nothing to reason about, skip.
        if ($accentColor === false || $accentColor === null || $accentColor === '') {
            continue;
        }
        // A real accent we can't parse as 6-digit hex (e.g. rgb()/hsl()/named
        // colors): we can't measure its luminance, so fail closed and enable the
        // scrim to protect white nav-text contrast rather than assuming it's safe.
        if (! is_string($accentColor) || ! preg_match('/^#?([0-9a-fA-F]{6})$/', $accentColor, $accentHex)) {
            $navNeedsScrim = true;
            break;
        }
        [$ar, $ag, $ab] = sscanf($accentHex[1], '%02x%02x%02x');
        $linChannel = static fn ($v) => ($v /= 255) <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        $accentLum = 0.2126 * $linChannel($ar) + 0.7152 * $linChannel($ag) + 0.0722 * $linChannel($ab);
        if (1.05 / ($accentLum + 0.05) < 4.5) { // white-on-accent below AA
            $navNeedsScrim = true;
            break;
        }
    }
@endphp
<style id="colorSchemeSetter">
    :root { --nav-scrim: {{ $navNeedsScrim ? '0.22' : '0' }}; }
    @foreach ($accents as $accent)
        @if($accent !== false)
            :root {
                --accent{{ $loop->iteration }}: {{{ $accent }}};
            }
        @endif
    @endforeach
</style>

<style id="fontStyleSetter">
    :root {
        --primary-font-family: '{{{ $themeFont }}}', 'Helvetica Neue', Helvetica, sans-serif;
    }
</style>


<style id="backgroundImageSetter">
    @if(!empty($themeBg))
            .rightpanel {
                background-image: url({!! filter_var($themeBg, FILTER_SANITIZE_URL) !!});
                opacity: {{ $themeOpacity }};
                mix-blend-mode: {{ $themeType == 'image' ? 'normal' : 'multiply' }};
                background-size: var(--background-size, cover);
                background-position: center;
                background-attachment: fixed;
            }

    @if($themeType === 'image')
        .rightpanel:before {
            background: none;
        }
    @endif
    @endif
</style>


@dispatchEvent('afterThemeColors')


<script>
    window.leantime.currentProject = '{{ session("currentProject") }}';
</script>
