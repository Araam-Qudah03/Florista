/* The Google map in the checkout's address sheet: search, "use my location", and a pin that stays in the middle while
   the map moves under it. It only sends the pin's position; the site measures the distance and sets the fee. Google's
   script loads when the sheet first opens, so other visitors never load it. */

let google_;

function loadGoogle(key, lang) {
  if (window.google?.maps?.importLibrary) return Promise.resolve(window.google.maps);
  google_ ??= new Promise((resolve, reject) => {
    const script = document.createElement("script");
    window.__mapReady = () => resolve(window.google.maps);
    script.src = `https://maps.googleapis.com/maps/api/js?${new URLSearchParams({ key, language: lang, region: "JO", v: "weekly", loading: "async", callback: "__mapReady" })}`;
    script.onerror = () => { google_ = undefined; script.remove(); reject(new Error("Google Maps did not load")); };
    document.head.append(script);
  });
  return google_;
}

document.addEventListener("alpine:init", () => {
  window.Alpine.data("addressMap", ({ key, lang, shop, texts }) => {
    // The pin is read from $wire: in these options it would change with every render and restart the map.
    // Kept outside Alpine's state: its proxies break Google's objects
    let wire, maps, map, places, session, asked = 0, timer, starting = false;
    let placeName = ""; // of the search result the pin is on; kept while zooming, gone once the pin moves

    return {
      query: "", results: [], message: "", locating: false,

      async start() {
        if (map || starting) return;
        starting = true;
        // Taken once, here: called from a search result, this.$wire is lost as soon as the list closes, and the pin
        // would move while the old distance and fee stay on the page
        wire = this.$wire;
        this.message = "";
        window.gm_authFailure = () => { this.message = texts.failed; };
        try {
          maps = await loadGoogle(key, lang);
          const { Map } = await maps.importLibrary("maps");
          const point = wire.point;
          map = new Map(this.$refs.map, {
            center: point ? { lat: point.lat, lng: point.lng } : shop, zoom: point ? 17 : 13,
            disableDefaultUI: true, zoomControl: true, gestureHandling: "greedy", clickableIcons: false,
          });
          map.addListener("dragend", () => { placeName = ""; this.send(); });
          map.addListener("click", e => this.goTo(e.latLng));
          map.addListener("zoom_changed", () => { if (wire.point) this.send(); });
        } catch { this.message = texts.failed; }
        starting = false;
      },

      goTo(position, name = "") {
        placeName = name;
        map.panTo(position);
        if (map.getZoom() < 16) map.setZoom(16);
        this.send(position);
      },

      // Waits for the map to rest: every pin is a paid request
      send(position) {
        clearTimeout(timer);
        timer = setTimeout(() => {
          const c = position ?? map.getCenter();
          const [lat, lng] = typeof c.lat === "function" ? [c.lat(), c.lng()] : [c.lat, c.lng];
          wire.setPoint(lat, lng, placeName);
        }, 500);
      },

      async search() {
        const input = this.query.trim(), turn = ++asked;
        this.message = "";
        if (!map || input.length < 3) { this.results = []; return; }
        try {
          places ??= await maps.importLibrary("places");
          session ??= new places.AutocompleteSessionToken();
          const { suggestions } = await places.AutocompleteSuggestion.fetchAutocompleteSuggestions({
            input, sessionToken: session, includedRegionCodes: ["jo"], language: lang, locationBias: { center: shop, radius: 30000 },
          });
          if (turn !== asked) return; // a newer search is on its way
          this.results = suggestions.filter(s => s.placePrediction).map(({ placePrediction: p }) => ({
            id: p.placeId, main: p.mainText?.text ?? p.text.text, sub: p.secondaryText?.text ?? "",
          }));
          if (!this.results.length) this.message = texts.none;
        } catch { this.message = texts.failed; }
      },

      async pick(result) {
        asked++;
        this.results = [];
        this.query = result.main;
        try {
          const place = new places.Place({ id: result.id, requestedLanguage: lang });
          await place.fetchFields({ fields: ["location"] });
          this.goTo(place.location, [result.main, result.sub].filter(Boolean).join(lang === "ar" ? "، " : ", "));
        } catch { this.message = texts.failed; }
        session = undefined; // Google bills one search up to the pick
      },

      locate() {
        this.message = "";
        if (!map) return;
        if (!navigator.geolocation) { this.message = texts.denied; return; }
        this.locating = true;
        navigator.geolocation.getCurrentPosition(
          ({ coords }) => { this.locating = false; this.goTo({ lat: coords.latitude, lng: coords.longitude }); },
          () => { this.locating = false; this.message = texts.denied; },
          { enableHighAccuracy: true, timeout: 12000 },
        );
      },
    };
  });
});
