<?php
// View: the map shown inside the iframe of the report form (same origin).
// A click sends the coordinates (and the street address when found) to the parent page.
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <base target="_blank">
  <title>Choose a location</title>
  <link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">
  <link rel="stylesheet" href="assets/css/map_picker.css">
  <script src="../assets/js/mb-tools.js"></script>
  <script src="assets/vendor/leaflet/leaflet.js" defer></script>
  <script src="assets/js/map_picker.js" defer></script>
</head>
<body>
  <div id="map" role="application" aria-label="Map: click to choose the location"></div>
  <p id="map-hint" role="status">Click on the map to choose the location</p>
</body>
</html>
