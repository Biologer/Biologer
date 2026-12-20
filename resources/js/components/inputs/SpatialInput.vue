<template>
  <div class="spatial-input">
    <b-field :label="trans('labels.field_observations.map')" class="is-required">
      <div ref="map" style="width: 100%; min-height: 400px"></div>
    </b-field>

    <div class="has-text-right">
      <span v-if="mapHasErrors" class="has-text-danger is-size-7">{{ trans('Some fields have errors') }}</span>

      <button type="button" class="button is-white is-small is-text" :class="{'has-text-danger': mapHasErrors}" @click="showDetails = !showDetails">{{ trans('labels.field_observations.details') }}</button>
    </div>

    <div v-show="showDetails">
      <div class="field is-grouped">
        <div class="field is-expanded is-required">
          <label class="label is-small">{{ trans('labels.field_observations.latitude') }}</label>

          <div class="control is-fullwidth">
            <input class="input is-small" :class="{'is-danger': errors.has('latitude')}" :value="latitude" @input="onLatitudeInput" placeholder="f.e. 42.5234">
          </div>

          <p class="help is-danger" v-if="errors.has('latitude')" v-text="errors.first('latitude')"></p>
        </div>

        <div class="field is-expanded is-required">
          <label class="label is-small">{{ trans('labels.field_observations.longitude') }}</label>

          <div class="control is-fullwidth">
            <input class="input is-small" :class="{'is-danger': errors.has('longitude')}" :value="longitude" @input="onLongitudeInput" placeholder="f.e. 19.1234">
          </div>

          <p class="help is-danger" v-if="errors.has('longitude')" v-text="errors.first('longitude')"></p>
        </div>
      </div>

      <div class="field is-grouped">
        <div class="field is-expanded">
          <label class="label is-small">{{ trans('labels.field_observations.accuracy_m') }}</label>

          <div class="control is-fullwidth">
            <input class="input is-small" :value="accuracy" @input="onAccuracyInput" placeholder="f.e. 100">
          </div>

          <p class="help is-danger" v-if="errors.has('accuracy')" v-text="errors.first('accuracy')"></p>
        </div>

        <div class="field is-expanded is-required">
          <label class="label is-small">{{ trans('labels.field_observations.elevation_m') }}</label>

          <div class="control is-fullwidth">
            <input class="input is-small" :value="elevation" @input="onElevationInput" placeholder="f.e. 500">
          </div>

          <p class="help is-danger" v-if="errors.has('elevation')" v-text="errors.first('elevation')"></p>
        </div>
      </div>

      <div class="field is-expanded">
        <label class="label is-small">{{ trans('labels.field_observations.location') }}</label>

        <div class="control is-fullwidth">
          <input class="input is-small" :class="{'is-danger': errors.has('location')}" :value="location" @input="onLocationInput" placeholder="Location">
        </div>

        <p class="help is-danger" v-if="errors.has('location')" v-text="errors.first('location')"></p>
      </div>

      <slot />
    </div>
  </div>
</template>

<script>
import _debounce from 'lodash/debounce'
import { setOptions, importLibrary } from '@googlemaps/js-api-loader'

const ZOOM_ONE = 6144000

export default {
  name: 'nzSpatialInput',

  props: {
    accuracy: Number,
    elevation: {
      type: Number,
      default: 100
    },
    latitude: {
      type: Number,
      default: 41.0
    },
    longitude: {
      type: Number,
      default: 19.0
    },
    location: {
      type: [String, Number],
      default: ''
    },
    errors: {
      type: Object,
      default() {
        return {}
      }
    },
    hasOtherErrors: {
      type: Boolean,
      default: false
    }
  },

  data() {
    return {
      emptyAccuracy: this.calculateEmptyAccuracy(window.App.gmaps.center.zoom),
      showDetails: false,
      elevationService: null,
      center: window.App.gmaps.center,
      map: null,
      marker: null,
      circle: null
    }
  },

  computed: {
    /**
     * Position object from coordinates.
     *
     * @return {Object}
     */
    position() {
      if (!this.coordinatesSet) {
        return null
      }

      return {lat: this.latitude, lng: this.longitude}
    },

    /**
     * Check if coordinate are set.
     *
     * @return {Boolean}
     */
    coordinatesSet() {
      return !(isNaN(this.latitude)||
        this.latitude === null ||
        isNaN(this.longitude) ||
        this.longitude === null
      )
    },

    /**
     * Check if any of the fields has an error.
     *
     * @return {Boolean}
     */
    mapHasErrors() {
      return this.hasOtherErrors ||
          this.errors.has('latitude') ||
          this.errors.has('longitude') ||
          this.errors.has('elevation') ||
          this.errors.has('accuracy') ||
          this.errors.has('location')
    },

    newAccuracy () {
      return this.accuracy || this.emptyAccuracy
    },

    centerCoordinates() {
      return this.position || {
        lat: this.center.latitude,
        lng: this.center.longitude
      }
    }
  },

  watch: {
    /**
     * Get elevation when coordinates change and keep the
     * map overlays in sync with them.
     */
    position(value) {
      if (this.coordinatesSet) {
        this.getElevation(value)
      }

      if (this.marker) {
        this.marker.setPosition(value)
      }

      this.syncCircle()
    },

    /**
     * Keep the accuracy circle radius in sync.
     */
    newAccuracy() {
      this.syncCircle()
    }
  },

  async mounted() {
    // The Maps script is only loaded on the pages that actually
    // render this component (window.App.gmaps.load is set there).
    if (!window.App.gmaps || !window.App.gmaps.load) {
      return
    }

    await this.initMap()

    this.setCurrentLocationAsMapCenter()
  },

  methods: {
    /**
     * Load the Google Maps script and set up the map, marker and
     * accuracy circle imperatively.
     */
    async initMap() {
      // The v2 functional API of @googlemaps/js-api-loader replaced the
      // old Loader class (option names changed: apiKey -> key, version -> v).
      setOptions({
        key: window.App.gmaps.apiKey,
        v: 'weekly',
        libraries: ['drawing'],
        language: document.documentElement.lang
      })

      await importLibrary('maps')

      this.map = new google.maps.Map(this.$refs.map, {
        center: this.centerCoordinates,
        zoom: this.center.zoom,
        streetViewControl: false
      })

      this.addMapTypeControl()

      this.map.addListener('click', (event) => {
        this.setMarker(event.latLng)
      })

      this.map.addListener('zoom_changed', () => {
        this.onZoomChanged(this.map.getZoom())
      })

      this.marker = new google.maps.Marker({
        map: this.map,
        position: this.position,
        draggable: true
      })

      this.marker.addListener('dragend', () => {
        this.setMarker(this.marker.getPosition())
      })

      this.syncCircle()
    },

    /**
     * Google no longer renders the native mapTypeControl by
     * default, so build a small Map/Satellite toggle and push
     * it into the map's top-left control position.
     */
    addMapTypeControl() {
      const control = document.createElement('div')
      control.className = 'buttons has-addons biologer-map-type-control'
      control.style.margin = '10px'

      const types = [
        { id: 'roadmap', label: this.trans('labels.field_observations.map_types.map') },
        { id: 'satellite', label: this.trans('labels.field_observations.map_types.satellite') }
      ]

      const buttons = types.map(({ id, label }) => {
        const button = document.createElement('button')

        button.type = 'button'
        button.className = 'button is-small'
        button.textContent = label

        button.addEventListener('click', () => {
          this.map.setMapTypeId(id)
        })

        control.appendChild(button)

        return { id, button }
      })

      const highlightActive = () => {
        const active = this.map.mapTypeId

        buttons.forEach(({ id, button }) => {
          button.classList.toggle('is-primary', id === active)
        })
      }

      // Keep the toggle in sync when the map type changes
      // (e.g. from keyboard or other programmatic changes).
      this.map.addListener('maptypeid_changed', highlightActive)

      highlightActive()

      this.map.controls[google.maps.ControlPosition.TOP_LEFT].push(control)
    },

    /**
     * Create or update the editable accuracy circle.
     */
    syncCircle() {
      if (!this.map || !this.position || !this.newAccuracy) {
        return
      }

      if (this.circle) {
        this.circle.setCenter(this.position)
        this.circle.setRadius(this.newAccuracy)

        return
      }

      this.circle = new google.maps.Circle({
        map: this.map,
        center: this.position,
        radius: this.newAccuracy,
        editable: true,
        strokeWeight: .75
      })

      this.circle.addListener('radius_changed', () => {
        this.updateRadius(this.circle.getRadius())
      })
    },

    /**
     * Cast to number or null.
     *
     * @param  {any} value
     * @return {Number}
     */
    castNumber(value) {
      return isNaN(value) || value === '' ? null : Number(value)
    },

    /**
     * Handle location input.
     * @param {Object} event
     */
    onLocationInput(event) {
      this.updateLocation(event.target.value)
    },

    /**
     * Sync location property.
     *
     * @param {String} value
     */
    updateLocation(value) {
      this.$emit('update:location', value)
    },

    /**
     * Handle longitude input.
     * @param  {[type]} event [description]
     * @return {[type]}       [description]
     */
    onLongitudeInput: _debounce(function (event) {
      this.updateLongitude(event.target.value)
    }, 1000),

    /**
     * Sync longitude property.
     *
     * @param {Number} value
     */
    updateLongitude(value) {
      this.$emit('update:longitude', this.castNumber(value))
    },

    /**
     * Handle latitude input.
     * @param {Object} event
     */
    onLatitudeInput: _debounce(function (event) {
      this.updateLatitude(event.target.value)
    }, 1000),

    /**
     * Sync latitude property.
     *
     * @param {Number} value
     */
    updateLatitude(value) {
      this.$emit('update:latitude', this.castNumber(value))
    },

    /**
    * Handle accuracy input.
    * @param {Object} event
    */
    onAccuracyInput: _debounce(function (event) {
      this.updateAccuracy(event.target.value)
    }, 1000),

    /**
     * Sync accuracy property.
     *
     * @param {Number} value
     */
    updateAccuracy(value) {
      this.$emit('update:accuracy', this.castNumber(value))
    },

    /**
     * Handle elevation input.
     * @param {Object} event
     */
    onElevationInput(event) {
      this.updateElevation(event.target.value)
    },

    /**
     * Sync elevation property.
     *
     * @param {Number} value
     */
    updateElevation(value) {
      this.$emit('update:elevation', this.castNumber(value))
    },

    /**
     * Update coordinates from marker position.
     *
     * @param {google.maps.LatLng} position
     */
    setMarker(position) {
      const lat = position.lat().toFixed(6)
      const lng = position.lng().toFixed(6)

      this.updateLatitude(lat)
      this.updateLongitude(lng)
    },

    /**
     * Update accuracy from circle radius on gmaps.
     *
     * @param  {Number} value
     */
    updateRadius(value) {
      let radius = parseInt(value)

      if (this.accuracy === null && radius === this.emptyAccuracy) {
        return
      }

      this.updateAccuracy(radius)
    },

    /**
     * Get elevation using Google's service.
     *
     * @param {Object} position
     */
    getElevation(position) {
      // Do nothing if we still don't have gmaps library loaded.
      if (!window.google || !google.maps || !google.maps.ElevationService) {
        return
      }

      // We don't initialize service when component is created
      // because Gmap library probably isn't loaded yet,
      // so we do it on first use of this method.
      if (!this.elevationService) {
        this.elevationService = new google.maps.ElevationService()
      }

      this.elevationService.getElevationForLocations({
        locations: [position]
      }, (results, status) => {
        if (status != google.maps.ElevationStatus.OK || !results.length) {
          return
        }

        const elevation = parseInt(results[0].elevation)

        this.$emit('elevation-fetched', elevation)

        this.updateElevation(elevation)
      })
    },

    /**
     * Recalculate default accuracy when zoom is changed.
     * @param  {Number} zoom
     */
    onZoomChanged(zoom) {
      this.emptyAccuracy = this.calculateEmptyAccuracy(zoom)
    },

    /**
     * Calculate accuracy based on map zoom.
     * @param  {Number} zoom
     * @return {Number}
     */
    calculateEmptyAccuracy(zoom) {
      return parseInt(ZOOM_ONE / Math.pow(2, zoom))
    },

    /**
     * Use browser location to set map center.
     */
    setCurrentLocationAsMapCenter() {
      // We don't want to use this feature if the marker is set.
      if (!navigator.geolocation || this.position) {
        return
      }

      navigator.geolocation.getCurrentPosition(position => {
        if (this.position) {
          return
        }

        this.center.latitude = position.coords.latitude
        this.center.longitude = position.coords.longitude
        this.center.zoom = 10

        if (this.map) {
          this.map.setCenter({lat: this.center.latitude, lng: this.center.longitude})
          this.map.setZoom(10)
        }
      })
    }
  }
}
</script>