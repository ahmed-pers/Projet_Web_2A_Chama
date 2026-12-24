/* Smart Lost & Found (mybledi) — interactive Leaflet + OpenStreetMap maps.
   No paid APIs: tiles come from OpenStreetMap, coordinates are stored on ITEMS. */
(function () {
  'use strict';

  var cfg = window.MAP_CONFIG || {};
  if (typeof window.L === 'undefined') return;

  var TILES = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
  var ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

  function baseMap(el, center, zoom) {
    var map = window.L.map(el, { scrollWheelZoom: false, zoomControl: true });
    map.setView(center, zoom);
    window.L.tileLayer(TILES, { attribution: ATTRIBUTION, maxZoom: 19 }).addTo(map);
    return map;
  }

  function pinIcon(type, label) {
    var kind = type === 'found' ? 'found' : 'lost';
    return window.L.divIcon({
      className: 'map-pin-wrap',
      html: '<span class="map-pin pin-' + kind + '"><span class="map-pin-text">' + label + '</span></span>',
      iconSize: [44, 44],
      iconAnchor: [22, 40],
      popupAnchor: [0, -36]
    });
  }

  function escapeText(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function haversine(lat1, lng1, lat2, lng2) {
    var R = 6371;
    var dLat = (lat2 - lat1) * Math.PI / 180;
    var dLng = (lng2 - lng1) * Math.PI / 180;
    var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
      Math.sin(dLng / 2) * Math.sin(dLng / 2);
    return 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  }

  /* ---------- Main browse map ---------- */
  var canvas = document.getElementById('mapCanvas');
  if (canvas) {
    var markers = cfg.markers || [];
    var first = markers[0];
    var center = cfg.center || (first ? [Number(first.lat), Number(first.lng)] : [36.8065, 10.1815]);
    var map = baseMap(canvas, center, cfg.zoom || 13);
    var layer = window.L.layerGroup().addTo(map);
    var radiusCircle = null;
    var userCenter = null;
    var radiusKm = Number(cfg.radiusKm || 0);
    var countEl = document.getElementById('mapCount');
    var locateBtn = document.getElementById('mapLocateBtn');

    if (center && radiusKm > 0) {
      radiusCircle = window.L.circle(center, {
        radius: radiusKm * 1000,
        color: '#C49A45',
        weight: 2,
        fillColor: '#E2C47C',
        fillOpacity: 0.12
      }).addTo(map);
    }

    if (cfg.bounds && cfg.bounds.length === 2) map.fitBounds(cfg.bounds, { padding: [30, 30], maxZoom: 15 });

    function renderMarkers() {
      layer.clearLayers();
      var visible = 0;
      markers.forEach(function (m) {
        var lat = Number(m.lat), lng = Number(m.lng);
        if (!isFinite(lat) || !isFinite(lng)) return;
        if (userCenter && radiusKm > 0 && haversine(userCenter[0], userCenter[1], lat, lng) > radiusKm) return;
        visible++;
        var popup = '<div class="map-popup">' +
          '<span class="badge ' + escapeText(m.type) + '">' + escapeText(m.typeLabel) + '</span>' +
          '<strong>' + escapeText(m.title) + '</strong>' +
          '<p class="muted">' + escapeText(m.location) + ' &bull; ' + escapeText(m.item_date) + '</p>' +
          '<a class="btn-small" href="' + escapeText(m.url) + '">' + escapeText(cfg.viewLabel || 'View') + '</a>' +
          '</div>';
        window.L.marker([lat, lng], { icon: pinIcon(m.type, m.typeShort) })
          .bindPopup(popup)
          .addTo(layer);
      });
      if (countEl) countEl.textContent = String(visible);
    }
    renderMarkers();

    if (locateBtn && navigator.geolocation) {
      locateBtn.addEventListener('click', function () {
        locateBtn.disabled = true;
        navigator.geolocation.getCurrentPosition(function (pos) {
          userCenter = [pos.coords.latitude, pos.coords.longitude];
          map.setView(userCenter, 13);
          if (radiusCircle) map.removeLayer(radiusCircle);
          if (radiusKm > 0) {
            radiusCircle = window.L.circle(userCenter, {
              radius: radiusKm * 1000,
              color: '#C49A45', weight: 2, fillColor: '#E2C47C', fillOpacity: 0.12
            }).addTo(map);
          }
          renderMarkers();
          locateBtn.disabled = false;
        }, function () {
          locateBtn.disabled = false;
          if (cfg.geoErrorLabel) window.alert(cfg.geoErrorLabel);
        }, { timeout: 8000, maximumAge: 60000 });
      });
    } else if (locateBtn) {
      locateBtn.hidden = true;
    }
  }

  /* ---------- Coordinate picker on create/edit ---------- */
  var picker = document.getElementById('coordPicker');
  var latInput = document.getElementById('latInput');
  var lngInput = document.getElementById('lngInput');
  if (picker && latInput && lngInput) {
    function readInputs() {
      var la = parseFloat(latInput.value);
      var lo = parseFloat(lngInput.value);
      return isFinite(la) && isFinite(lo) && la >= -90 && la <= 90 && lo >= -180 && lo <= 180
        ? [la, lo] : null;
    }
    var start = readInputs() || (cfg.center || [36.8065, 10.1815]);
    var pMap = baseMap(picker, start, readInputs() ? 14 : 12);
    var marker = readInputs() ? window.L.marker(start, { draggable: true }).addTo(pMap) : null;

    function setMarker(latlng) {
      if (marker) {
        marker.setLatLng(latlng);
      } else {
        marker = window.L.marker(latlng, { draggable: true }).addTo(pMap);
        marker.on('dragend', function () {
          var p = marker.getLatLng();
          latInput.value = p.lat.toFixed(6);
          lngInput.value = p.lng.toFixed(6);
        });
      }
      latInput.value = latlng.lat.toFixed(6);
      lngInput.value = latlng.lng.toFixed(6);
    }

    if (marker) {
      marker.on('dragend', function () {
        var p = marker.getLatLng();
        latInput.value = p.lat.toFixed(6);
        lngInput.value = p.lng.toFixed(6);
      });
    }

    pMap.on('click', function (e) { setMarker(e.latlng); });

    [latInput, lngInput].forEach(function (input) {
      input.addEventListener('change', function () {
        var pair = readInputs();
        if (pair) {
          pMap.setView(pair, 14);
          setMarker({ lat: pair[0], lng: pair[1] });
        }
      });
    });

    var clearBtn = document.getElementById('coordClearBtn');
    if (clearBtn) {
      clearBtn.addEventListener('click', function () {
        latInput.value = '';
        lngInput.value = '';
        if (marker) { pMap.removeLayer(marker); marker = null; }
      });
    }

    var locationInput = document.querySelector('input[name="location"]');
    var gazetteer = cfg.gazetteer || {};
    if (locationInput) {
      locationInput.addEventListener('change', function () {
        if (readInputs()) return;
        var norm = locationInput.value.toLowerCase().trim()
          .replace(/[\u064b-\u0652\u0640]/g, '')
          .replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/[ؤ]/g, 'و').replace(/[ئ]/g, 'ي')
          .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
          .replace(/[^\p{L}\p{N}]+/gu, ' ')
          .trim();
        var keys = Object.keys(gazetteer);
        for (var i = 0; i < keys.length; i++) {
          if (norm && norm.indexOf(keys[i]) !== -1) {
            var coords = gazetteer[keys[i]];
            pMap.setView(coords, 14);
            setMarker({ lat: coords[0], lng: coords[1] });
            break;
          }
        }
      });
    }
  }

  /* ---------- Detail page location preview ---------- */
  var detailMap = document.getElementById('detailMap');
  if (detailMap) {
    var dm = baseMap(detailMap, [Number(detailMap.dataset.lat), Number(detailMap.dataset.lng)], 14);
    window.L.marker(
      [Number(detailMap.dataset.lat), Number(detailMap.dataset.lng)],
      { icon: pinIcon(detailMap.dataset.type, detailMap.dataset.typeShort) }
    ).addTo(dm).bindPopup('<strong>' + escapeText(detailMap.dataset.title) + '</strong><br>' +
      escapeText(detailMap.dataset.location));
  }
})();
