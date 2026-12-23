/**
 * Leaflet tile loader with provider fallback.
 *
 * Some deployments cannot reach a given tile host (blocked egress, proxy, SNI
 * filtering). The map must stay usable for placing the marker and drawing the
 * geofence even when no tile server answers, so this helper switches providers
 * and finally reports failure instead of showing an empty grey box.
 */
(function () {
  var DEFAULT_PROVIDERS = [
    {
      url: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
      attribution: '&copy; OpenStreetMap',
      subdomains: 'abc',
      maxZoom: 19
    },
    {
      url: 'https://tile.openstreetmap.de/{z}/{x}/{y}.png',
      attribution: '&copy; OpenStreetMap (DE)',
      maxZoom: 19
    },
    {
      url: 'https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png',
      attribution: '&copy; OpenStreetMap &copy; CARTO',
      subdomains: 'abcd',
      maxZoom: 20
    },
    {
      url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
      attribution: 'Tiles &copy; Esri',
      maxZoom: 19
    }
  ];

  function gridFallback(el) {
    el.classList.add('map-no-tiles');
    if (el.querySelector('.map-no-tiles__note')) return;

    var note = document.createElement('div');
    note.className = 'map-no-tiles__note';
    note.innerHTML = '<strong>تعذّر تحميل صور الخريطة</strong><span>يمكنك سحب الدبوس أو إدخال الإحداثيات يدوياً — الحفظ يعمل بشكل طبيعي.</span>';
    el.appendChild(note);
  }

  function clearFallback(el) {
    el.classList.remove('map-no-tiles');
    var note = el.querySelector('.map-no-tiles__note');
    if (note) note.remove();
  }

  function providerList(custom) {
    var list = Array.isArray(custom) && custom.length ? custom : DEFAULT_PROVIDERS;

    return list.map(function (item) {
      if (typeof item === 'string') return { url: item, attribution: '&copy; OpenStreetMap', maxZoom: 19 };
      return item;
    });
  }

  window.MaggaditMap = window.MaggaditMap || {};

  /**
   * @param {L.Map} map
   * @param {{el?: HTMLElement, providers?: Array|string, onStatus?: function(string)}} options
   */
  window.MaggaditMap.attachTiles = function (map, options) {
    options = options || {};
    var el = options.el || map.getContainer();
    var providers = providerList(options.providers);
    var state = { index: -1, layer: null, loaded: false, timer: null, failures: 0 };

    function detach() {
      if (state.layer) {
        map.removeLayer(state.layer);
        state.layer = null;
      }
    }

    function tryNext() {
      detach();
      state.index += 1;
      state.failures = 0;
      state.loaded = false;

      if (state.index >= providers.length) {
        gridFallback(el);
        if (options.onStatus) options.onStatus('failed');
        return;
      }

      var provider = providers[state.index];
      var layer = L.tileLayer(provider.url, {
        maxZoom: provider.maxZoom || 19,
        subdomains: provider.subdomains || 'abc',
        attribution: provider.attribution || '&copy; OpenStreetMap',
        crossOrigin: true
      });

      layer.on('tileload', function () {
        state.loaded = true;
        clearFallback(el);
        if (options.onStatus) options.onStatus('ok');
      });

      layer.on('tileerror', function () {
        state.failures += 1;

        if (!state.loaded && state.failures >= 4) {
          tryNext();
        }
      });

      layer.addTo(map);
      state.layer = layer;

      clearTimeout(state.timer);
      state.timer = setTimeout(function () {
        if (!state.loaded) tryNext();
      }, 4000);
    }

    tryNext();

    return {
      retry: function () {
        state.index = -1;
        tryNext();
      },
      currentProvider: function () {
        return state.index >= 0 && state.index < providers.length ? providers[state.index].url : null;
      }
    };
  };
})();
