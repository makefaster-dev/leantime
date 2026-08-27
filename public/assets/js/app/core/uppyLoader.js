/**
 * On-demand loader for the file-upload library.
 *
 * Upload UIs construct `new Uppy.Uppy(...)` and reference plugin classes as
 * `Uppy.PluginName` from inline template scripts. This stub stands in for the
 * global until the first constructor call, then injects the real bundle
 * (compiled-uppy-component) and replays every queued call on the real
 * instance, so pages without an upload UI never download it.
 */
(function () {
    if (window.Uppy && !window.Uppy.__lazyStub) {
        return;
    }

    var loading = null;

    function load() {
        if (loading) {
            return loading;
        }
        loading = new Promise(function (resolve, reject) {
            var script = document.createElement('script');
            script.src = leantime.appUrl + '/dist/js/compiled-uppy-component.' + leantime.version + '.min.js';
            script.onload = function () { resolve(window.Uppy); };
            script.onerror = reject;
            document.head.appendChild(script);
        });
        return loading;
    }

    function StubInstance(opts) {
        var self = this;
        this.__queue = [];
        this.__real = null;
        load().then(function (RealUppy) {
            self.__real = new RealUppy.Uppy(opts);
            var queued = self.__queue;
            self.__queue = [];
            queued.forEach(function (call) { self.__forward(call.method, call.args); });
        });
    }

    StubInstance.prototype.__forward = function (method, args) {
        var real = this.__real;
        // Plugin markers recorded before the load become the real plugin classes.
        var mapped = Array.prototype.map.call(args, function (arg) {
            return (arg && arg.__uppyPlugin) ? window.Uppy[arg.__uppyPlugin] : arg;
        });
        if (typeof real[method] !== 'function') {
            return undefined;
        }
        var result = real[method].apply(real, mapped);
        return result === real ? this : result;
    };

    ['use', 'on', 'off', 'once', 'setOptions', 'upload', 'cancelAll', 'addFile',
        'getPlugin', 'removePlugin', 'close', 'destroy', 'reset'].forEach(function (method) {
        StubInstance.prototype[method] = function () {
            if (this.__real) {
                return this.__forward(method, arguments);
            }
            this.__queue.push({ method: method, args: arguments });
            return this;
        };
    });

    window.Uppy = new Proxy({ __lazyStub: true, Uppy: StubInstance, load: load }, {
        get: function (target, name) {
            if (name in target) {
                return target[name];
            }
            if (typeof name !== 'string') {
                return undefined;
            }
            // Any other property read is a plugin class reference.
            return { __uppyPlugin: name };
        }
    });
})();
