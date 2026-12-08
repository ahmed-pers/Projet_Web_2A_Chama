/* Map inside the iframe. A click puts a marker, then tells the parent page (the report form):
   - immediately: the coordinates
   - then: the street address found by OpenStreetMap (Nominatim), if any
   The parent only accepts messages coming from its own origin. */
(function () {
  "use strict";

  var DEFAULT_CENTER = [36.8065, 10.1815]; // Tunis
  var hint = document.getElementById("map-hint");
  var map = L.map("map", { zoomControl: true }).setView(DEFAULT_CENTER, 13);

  L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution: "&copy; OpenStreetMap contributors"
  }).addTo(map);

  var marker = null;
  var lastRequest = 0;

  function send(payload) {
    window.parent.postMessage(
      Object.assign({ type: "fixmycity:location" }, payload),
      window.location.origin
    );
  }

  function shortAddress(data) {
    if (!data) return "";
    var a = data.address || {};
    var parts = [
      a.road || a.pedestrian || a.footway || a.neighbourhood,
      a.suburb || a.neighbourhood || a.quarter,
      a.city || a.town || a.village || a.municipality
    ].filter(function (p, i, all) { return p && all.indexOf(p) === i; });
    var text = parts.length ? parts.join(", ") : (data.display_name || "");
    return text.slice(0, 255);
  }

  function reverseGeocode(lat, lng, requestId) {
    var controller = new AbortController();
    var timer = setTimeout(function () { controller.abort(); }, 5000);
    var url = "https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&addressdetails=1" +
              "&lat=" + encodeURIComponent(lat) + "&lon=" + encodeURIComponent(lng);

    return fetch(url, { signal: controller.signal, headers: { "Accept": "application/json" } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .catch(function () { return null; })
      .then(function (data) {
        clearTimeout(timer);
        if (requestId !== lastRequest) return; // a newer click happened meanwhile
        var address = shortAddress(data);
        hint.textContent = address || (lat + ", " + lng);
        send({ lat: lat, lng: lng, address: address, done: true });
      });
  }

  map.on("click", function (event) {
    var lat = Number(event.latlng.lat.toFixed(6));
    var lng = Number(event.latlng.lng.toFixed(6));

    if (marker) {
      marker.setLatLng([lat, lng]);
    } else {
      marker = L.marker([lat, lng]).addTo(map);
    }

    lastRequest += 1;
    hint.textContent = lat + ", " + lng + " \u2013 looking for the address\u2026";
    send({ lat: lat, lng: lng, address: "", done: false }); // coordinates are written right away
    reverseGeocode(lat, lng, lastRequest);
  });
})();
