<template>
  <form :action="action" method="POST" :lang="locale" class="field-observation-form">
    <div class="columns is-desktop">
      <div class="column is-half-desktop">
        <nz-taxon-autocomplete
          v-model="form.taxon_suggestion"
          @select="onTaxonSelect"
          :taxon="observation.taxon"
          :error="form.errors.has('taxon_id')"
          :message="form.errors.has('taxon_id') ? form.errors.first('taxon_id') : null"
          autofocus
          ref="taxonAutocomplete"
          :label="trans('labels.field_observations.taxon')"
          :placeholder="trans('labels.field_observations.search_for_taxon')"
        />

        <nz-date-input
          v-model:year="form.year"
          v-model:month="form.month"
          v-model:day="form.day"
          :errors="form.errors"
          :label="trans('labels.field_observations.date')"
          :placeholders="{
              year: trans('labels.field_observations.year'),
              month: trans('labels.field_observations.month'),
              day: trans('labels.field_observations.day')
          }"
        />

        <b-field :label="trans('labels.field_observations.photos')">
          <div class="columns">
            <div class="column is-one-third">
              <nz-photo-upload
                :image-url="getObservationPhotoAttribute(0, 'url')"
                :image-path="getObservationPhotoAttribute(0, 'path')"
                :image-license="getObservationPhotoAttribute(0, 'license')"
                :licenses="imageLicenses"
                :text="trans('labels.field_observations.upload')"
                @uploaded="onPhotoUploaded"
                @removed="onPhotoRemoved"
                @cropped="onPhotoCropped"
                @license-changed="onLicenseChanged(0, $event)"
                :errors="form.errors"
                ref="photoUpload-1"
              />
            </div>

            <div class="column is-one-third">
              <nz-photo-upload
                :image-url="getObservationPhotoAttribute(1, 'url')"
                :image-path="getObservationPhotoAttribute(1, 'path')"
                :image-license="getObservationPhotoAttribute(1, 'license')"
                :licenses="imageLicenses"
                :text="trans('labels.field_observations.upload')"
                @uploaded="onPhotoUploaded"
                @removed="onPhotoRemoved"
                @cropped="onPhotoCropped"
                @license-changed="onLicenseChanged(1, $event)"
                :errors="form.errors"
                ref="photoUpload-2"
              />
            </div>

            <div class="column is-one-third">
              <nz-photo-upload
                :image-url="getObservationPhotoAttribute(2, 'url')"
                :image-path="getObservationPhotoAttribute(2, 'path')"
                :image-license="getObservationPhotoAttribute(2, 'license')"
                :licenses="imageLicenses"
                :text="trans('labels.field_observations.upload')"
                @uploaded="onPhotoUploaded"
                @removed="onPhotoRemoved"
                @cropped="onPhotoCropped"
                @license-changed="onLicenseChanged(2, $event)"
                :errors="form.errors"
                ref="photoUpload-3"
              />
            </div>
          </div>
        </b-field>
      </div>

      <div class="column is-half-desktop">
        <nz-spatial-input
          v-model:latitude="form.latitude"
          v-model:longitude="form.longitude"
          v-model:location="form.location"
          v-model:accuracy="form.accuracy"
          v-model:elevation="form.elevation"
          :errors="form.errors"
        />
      </div>
    </div>

    <button
      type="button"
      class="button is-text"
      @click="showMoreDetails = !showMoreDetails"
    >
      {{ showMoreDetails ? trans('labels.field_observations.less_details') : trans('labels.field_observations.more_details') }}
    </button>

    <div class="mt-4" v-show="showMoreDetails">
      <div class="columns">
        <div class="column">
          <b-field
            :label="trans('labels.field_observations.stage')"
            label-for="stage"
            :type="form.errors.has('stage_id') ? 'is-danger' : null"
            :message="form.errors.has('stage_id') ? form.errors.first('stage_id') : null"
          >
            <b-select id="stage" v-model="form.stage_id" :disabled="!stages.length" @update:model-value="lastStageId = $event" expanded>
              <option :value="null">{{ trans('labels.field_observations.choose_a_stage') }}</option>
              <option v-for="stage in stages" :value="stage.id" :key="stage.id" v-text="trans(`stages.${stage.name}`)"></option>
            </b-select>
          </b-field>
        </div>

        <div class="column">
          <b-field
            :label="trans('labels.field_observations.sex')"
            :type="form.errors.has('sex') ? 'is-danger' : null"
            :message="form.errors.has('sex') ? form.errors.first('sex') : null"
          >
            <b-select v-model="form.sex" expanded>
              <option :value="null">{{ trans('labels.field_observations.choose_a_value') }}</option>
              <option v-for="(label,sex) in sexes" :key="sex" :value="sex" v-text="label"></option>
            </b-select>
          </b-field>
        </div>
      </div>

      <b-field
        :label="trans('labels.field_observations.types')"
        :error="form.errors.has('observation_types_ids')"
        :message="form.errors.has('observation_types_ids') ? form.errors.first('observation_types_ids') : null"
      >
        <b-taginput
          v-model="selectedObservationTypes"
          :data="availableObservationTypes"
          autocomplete
          :allowNew="false"
          field="name"
          icon="tag"
          :placeholder="trans('labels.field_observations.types_placeholder')"
          @typing="onTypeTyping"
          @keyup.delete="onTypeBackspace"
          open-on-focus
        >
          <template v-slot:default="props">
            <span>{{ props.option.name }}</span>
          </template>
        </b-taginput>
      </b-field>

      <template v-if="hasMicrophotographyType">
        <b-field
          :label="trans('labels.field_observations.microphotography_photos')"
          :error="form.errors.has('microphotography_photos')"
          :message="form.errors.has('microphotography_photos') ? form.errors.first('microphotography_photos') : (!form.microphotography_photos.length ? trans('labels.field_observations.microphotography_photo_required') : null)"
        >
          <div class="columns">
            <div class="column is-one-third">
              <nz-photo-upload
                :image-url="getMicrophotographyPhotoAttribute(0, 'url')"
                :image-path="getMicrophotographyPhotoAttribute(0, 'path')"
                :image-license="getMicrophotographyPhotoAttribute(0, 'license')"
                :licenses="imageLicenses"
                :text="trans('labels.field_observations.upload')"
                @uploaded="onMicrophotographyPhotoUploaded"
                @removed="onMicrophotographyPhotoRemoved"
                @cropped="onMicrophotographyPhotoCropped"
                @license-changed="onMicrophotographyLicenseChanged(0, $event)"
                :errors="form.errors"
                ref="microphotographyUpload-1"
              />
            </div>

            <div class="column is-one-third">
              <nz-photo-upload
                :image-url="getMicrophotographyPhotoAttribute(1, 'url')"
                :image-path="getMicrophotographyPhotoAttribute(1, 'path')"
                :image-license="getMicrophotographyPhotoAttribute(1, 'license')"
                :licenses="imageLicenses"
                :text="trans('labels.field_observations.upload')"
                @uploaded="onMicrophotographyPhotoUploaded"
                @removed="onMicrophotographyPhotoRemoved"
                @cropped="onMicrophotographyPhotoCropped"
                @license-changed="onMicrophotographyLicenseChanged(1, $event)"
                :errors="form.errors"
                ref="microphotographyUpload-2"
              />
            </div>

            <div class="column is-one-third">
              <nz-photo-upload
                :image-url="getMicrophotographyPhotoAttribute(2, 'url')"
                :image-path="getMicrophotographyPhotoAttribute(2, 'path')"
                :image-license="getMicrophotographyPhotoAttribute(2, 'license')"
                :licenses="imageLicenses"
                :text="trans('labels.field_observations.upload')"
                @uploaded="onMicrophotographyPhotoUploaded"
                @removed="onMicrophotographyPhotoRemoved"
                @cropped="onMicrophotographyPhotoCropped"
                @license-changed="onMicrophotographyLicenseChanged(2, $event)"
                :errors="form.errors"
                ref="microphotographyUpload-3"
              />
            </div>
          </div>
        </b-field>
      </template>

      <template v-if="hasDnaType">
        <b-field
          :label="trans('labels.field_observations.dna_sequence')"
          label-for="dna_sequence"
          :error="form.errors.has('dna_sequence')"
          :message="form.errors.has('dna_sequence') ? form.errors.first('dna_sequence') : null"
        >
          <b-input id="dna_sequence" type="textarea" v-model="form.dna_sequence" />
        </b-field>

        <b-field
          :label="trans('labels.field_observations.dna_link')"
          label-for="dna_link"
          :error="form.errors.has('dna_link')"
          :message="form.errors.has('dna_link') ? form.errors.first('dna_link') : null"
        >
          <b-input id="dna_link" v-model="form.dna_link" />
        </b-field>
      </template>

      <b-field
        v-if="usesAtlasCodes"
        :label="trans('labels.field_observations.atlas_code')"
        label-for="atlas-code"
        :type="form.errors.has('atlas_code') ? 'is-danger' : null"
        :message="form.errors.has('atlas_code') ? form.errors.first('atlas_code') : null"
      >
        <b-select id="atlas-code" v-model="form.atlas_code" expanded>
          <option :value="null">{{ trans('labels.field_observations.choose_a_value') }}</option>
          <option v-for="atlasCode in atlasCodes" :value="atlasCode.code" v-text="atlasCode.name" :key="atlasCode.code"></option>
        </b-select>
      </b-field>

      <b-field
        :label="trans('labels.field_observations.number')"
        label-for="number"
        :type="form.errors.has('number') ? 'is-danger' : null"
        :message="form.errors.has('number') ? form.errors.first('number') : null"
      >
        <b-input id="number" type="number" v-model="form.number" />
      </b-field>

      <b-field
        :label="trans('labels.field_observations.note')"
        label-for="note"
        :error="form.errors.has('note')"
        :message="form.errors.has('note') ? form.errors.first('note') : null"
      >
        <b-input id="note" type="textarea" v-model="form.note" />
      </b-field>

      <div class="columns">
        <div class="column">
          <b-field
            :label="trans('labels.field_observations.habitat')"
            label-for="habitat"
            :error="form.errors.has('habitat')"
            :message="form.errors.has('habitat') ? form.errors.first('habitat') : null"
          >
            <b-input id="habitat" name="habitat" v-model="form.habitat" />
          </b-field>
        </div>

        <div class="column">
          <b-field
            :label="trans('labels.literature_observations.found_on')"
            :type="form.errors.has('found_on') ? 'is-danger' : null"
            :message="form.errors.has('found_on') ? form.errors.first('found_on') : null"
          >
            <template v-slot:label>
<label for="found_on" class="label">
              <b-tooltip :label="trans('labels.literature_observations.found_on_tooltip')" class="is-dashed">
                {{ trans('labels.literature_observations.found_on') }}
              </b-tooltip>
            </label>
</template>

            <b-input id="found_on" name="found_on" v-model="form.found_on"/>
          </b-field>
        </div>
      </div>

      <b-field
        :label="trans('labels.field_observations.time')"
        label-for="time"
        :type="form.errors.has('time') ? 'is-danger' : null"
        :message="form.errors.has('time') ? form.errors.first('time') : null"
      >
        <b-timepicker
          id="time"
          :model-value="time"
          @update:model-value="onTimeInput"
          :placeholder="trans('labels.field_observations.click_to_select')"
          icon="clock-o"
          :mobile-native="false"
        >
          <button type="button" class="button is-danger" @click="form.time = null">
            <b-icon icon="close"></b-icon>
          </button>
        </b-timepicker>
      </b-field>

      <div class="columns">
        <div class="column">
          <b-field
            :label="trans('labels.literature_observations.project')"
            :type="form.errors.has('project') ? 'is-danger' : null"
            :message="form.errors.has('project') ? form.errors.first('project') : null"
          >
            <template v-slot:label>
<label for="project" class="label">
              <b-tooltip :label="trans('labels.literature_observations.project_tooltip')" class="is-dashed">
                {{ trans('labels.literature_observations.project') }}
              </b-tooltip>
            </label>
</template>

            <b-input id="project" name="project" v-model="form.project"/>
          </b-field>
        </div>

        <div class="column">
          <b-field
            :label="trans('labels.field_observations.dataset')"
            label-for="dataset"
            :type="form.errors.has('dataset') ? 'is-danger' : null"
            :message="form.errors.has('dataset') ? form.errors.first('dataset') : null"
          >
            <b-input id="dataset" name="dataset" v-model="form.dataset" />
          </b-field>
        </div>
      </div>

      <b-checkbox v-model="form.found_dead">{{ trans('labels.field_observations.found_dead') }}</b-checkbox>

      <b-field
        :label="trans('labels.field_observations.found_dead_note')"
        label-for="found_dead_note"
        v-if="form.found_dead"
        :error="form.errors.has('found_dead_note')"
        :message="form.errors.has('found_dead_note') ? form.errors.first('found_dead_note') : null"
      >
        <b-input id="found_dead_note" type="textarea" v-model="form.found_dead_note" />
      </b-field>

      <template v-if="showObserverIdentifier">
        <nz-user-autocomplete
          v-model="form.observer"
          @select="onObserverSelect"
          :error="form.errors.has('observer')"
          :message="form.errors.has('observer') ? form.errors.first('observer') : null"
          :user="form.observed_by"
          :label="trans('labels.field_observations.observer')"
          :placeholder="currentUser.full_name"
        />

        <nz-user-autocomplete
          v-model="form.identifier"
          @select="onIdentifierSelect"
          :error="form.errors.has('identifier')"
          :message="form.errors.has('identifier') ? form.errors.first('identifier') : null"
          :user="form.identified_by"
          :label="trans('labels.field_observations.identifier')"
          :disabled="!isIdentified"
        />
      </template>

      <div class="columns">
        <div class="column">
          <b-field
            :label="trans('labels.field_observations.data_license')"
            label-for="data_license"
            :type="form.errors.has('data_license') ? 'is-danger' : null"
            :message="form.errors.has('data_license') ? form.errors.first('data_license') : null"
          >
            <b-select id="data_license" v-model="form.data_license" expanded>
              <option :value="null">{{ trans('labels.field_observations.default') }}</option>
              <option v-for="(label, value) in dataLicenses" :value="value" v-text="label" :key="`license-${value}`"></option>
            </b-select>
          </b-field>
        </div>
      </div>
    </div>

    <hr>

    <b-tooltip :label="trans('labels.field_observations.save_tooltip')">
    <button
      type="submit"
      class="button is-primary mr-2"
      :class="{
          'is-loading': submittingWithRedirect
      }"
      @click.prevent="submitWithRedirect"
    >
      {{ trans('buttons.save') }}
    </button>
    </b-tooltip>

    <b-tooltip :label="trans('labels.field_observations.save_more_tooltip')">
    <button
      type="submit"
      class="button is-primary mr-2"
      :class="{
          'is-outlined': !submittingWithoutRedirect,
          'is-loading': submittingWithoutRedirect
      }"
      @click.prevent="submitWithoutRedirect"
      v-if="submitMore"
    >
      {{ trans('buttons.save_more') }}
    </button>
    </b-tooltip>

    <a :href="cancelUrl" class="button is-text" @click="onCancel">{{ trans('buttons.cancel') }}</a>
  </form>
</template>

<script>
import Form from 'form-backend-validation'
import dayjs from '@/dayjs'
import _get from 'lodash/get'
import _find from 'lodash/find'
import _includes from 'lodash/includes'
import _findIndex from 'lodash/findIndex'
import _remove from 'lodash/remove'
import _cloneDeep from 'lodash/cloneDeep'
import FormMixin from '@/mixins/FormMixin'
import UserMixin from '@/mixins/UserMixin'
import NzDateInput from '@/components/inputs/DateInput'
import NzPhotoUpload from '@/components/inputs/PhotoUpload'
import NzSpatialInput from '@/components/inputs/SpatialInput'
import NzTaxonAutocomplete from '@/components/inputs/TaxonAutocomplete'
import NzUserAutocomplete from '@/components/inputs/UserAutocomplete'

export default {
  name: 'nzFieldObservationForm',

  mixins: [FormMixin, UserMixin],

  components: {
    NzDateInput,
    NzPhotoUpload,
    NzSpatialInput,
    NzTaxonAutocomplete,
    NzUserAutocomplete
  },

  props: {
    observation: {
      type: Object,
      default() {
        return {
          taxon: null,
          taxon_id: null,
          taxon_suggestion: '',
          year: dayjs().year(),
          month: dayjs().month() + 1,
          day: dayjs().date(),
          latitude: null,
          longitude: null,
          accuracy: null,
          elevation: null,
          location: '',
          photos: [],
          observer: '',
          identifier: '',
          note: '',
          sex: null,
          number: null,
          project: null,
          habitat: null,
          found_on: null,
          stage_id: null,
          found_dead: false,
          found_dead_note: '',
          data_license: null,
          image_license: null,
          time: null,
          types: [],
          observed_by_id: null,
          observed_by: null,
          identified_by_id: null,
          identified_by: null,
          dataset: null,
          atlas_code: null,
          dna_sequence: null,
          dna_link: null,
          microphotography_photos: [],
        }
      }
    },

    dataLicenses: {
        type: Object,
        default: () => ({})
    },

    imageLicenses: {
        type: Object,
        default: () => ({})
    },

    sexes: {
        type: Object,
        default: () => ({})
    },

    observationTypes: {
        type: Array,
        default: () => []
    },

    showObserverIdentifier: Boolean,

    atlasCodes: Array,

    defaultStage: {
      type: Number,
      required: false,
      default: null,
    }
  },

  data() {
    return {
      keepAfterSubmit: this.getAttributesToKeep(),
      showMoreDetails: false,
      locale: window.App.locale,
      observationTypeSearch: '',
      shouldClearType: false,
      exifExtracted: false,
      lastStageId: this.observation.stage_id || this.defaultStage,
    }
  },

  computed: {
    stages() {
      return this.form.taxon ? this.form.taxon.stages : []
    },

    time() {
      return this.form.time ? dayjs(this.form.time, 'HH:mm').toDate() : null
    },

    selectedObservationTypes: {
      get() {
        return this.observationTypes.filter(type =>
          _includes(this.form.observation_types_ids, type.id)
        )
      },

      set(value) {
        this.form.observation_types_ids = value.map(type => type.id)
      }
    },

    availableObservationTypes() {
      return this.observationTypes.filter(type => {
        return !_includes(this.form.observation_types_ids, type.id) &&
          type.name.toLowerCase().includes(this.observationTypeSearch.toLowerCase())
      })
    },

    isIdentified() {
      return !!(this.form.taxon_id || this.form.taxon_suggestion)
    },

    /**
     * Check if identification is changed compared to the original observation.
     * @return {Boolean}
     */
    identificationChanged() {
      return this.form.taxon_id != this.observation.taxon_id ||
        this.form.taxon_suggestion != this.observation.taxon_suggestion
    },

    usesAtlasCodes() {
      return this.form.taxon ? this.form.taxon.uses_atlas_codes : false;
    },

    microphotographyType() {
      return _find(this.observationTypes, { slug: 'microphotography' })
    },

    dnaType() {
      return _find(this.observationTypes, { slug: 'dna' })
    },

    hasMicrophotographyType() {
      return !!(this.microphotographyType
        && _includes(this.form.observation_types_ids, this.microphotographyType.id))
    },

    hasDnaType() {
      return !!(this.dnaType
        && _includes(this.form.observation_types_ids, this.dnaType.id))
    }
  },

  created() {
    this.setDefaultObservationType()
  },

  methods: {
    /**
     * Create new form instance.
     *
     * @return {Form}
     */
    newForm() {
      const observation = this.observation

      // If crop is not set on existing photos, we can't crop them.
      observation.photos.forEach(photo => {
        photo.crop = null
      })

      // Same for microphotography photos.
      ;(observation.microphotography_photos || []).forEach(photo => {
        photo.crop = null
      })

      return new Form({
        ...observation,
        observation_types_ids: observation.types.map(type => type.id),
        reason: null
      }, {
        resetOnSuccess: false
      })
    },

    /**
     * Performa after submit without redirect is successful.
     */
    hookAfterSubmitWithoutRedirect() {
      this.setDefaultObservationType()
      this.clearPhotos()
      // Focus on taxon autocomplete input.
      this.$refs.taxonAutocomplete.focusOnInput()
    },

    /**
     * Clear all photos.
     */
    clearPhotos() {
      [1, 2, 3].forEach(number => {
        this.$refs[`photoUpload-${number}`].clearPhoto()
      })

      [1, 2, 3].forEach(number => {
        const photoUpload = this.$refs[`microphotographyUpload-${number}`]

        if (photoUpload) {
          photoUpload.clearPhoto()
        }
      })
    },

    /**
     * Handle taxon veing selected.
     *
     * @param {Object} value
     */
    onTaxonSelect(taxon) {
      this.form.taxon = taxon || null
      this.form.taxon_id = taxon ? taxon.id : null
      this.form.taxon_suggestion = taxon ? taxon.name : null

      const invalidStage = this.lastStageId && !_find(this.stages, stage => stage.id === this.lastStageId)

      this.form.stage_id = invalidStage ? null : this.lastStageId

      if (!this.usesAtlasCodes) {
        this.form.atlas_code = null;
      }

      this.updateIdentifier()
    },

    /**
     * Set time.
     */
    onTimeInput(value) {
      this.form.time = value ? dayjs(value).format('HH:mm') : null
    },

    /**
     * Add uploaded photo's filename to array.
     *
     * @param {String} file name
     */
    onPhotoUploaded(image) {
      this.form.photos.push({
				path: image.path,
				crop: image.crop,
				license: image.license
      })

      const availableType = _find(this.availableObservationTypes, { slug: 'photographed' })

      if (availableType) {
        this.pushSelectedObservationType(availableType)
      }

      this.promptToExtractExifData(image)
    },

    /**
     * Remove photo from form.
     *
     * @param {Object} image
     */
    onPhotoRemoved(image) {
      _remove(this.form.photos, { path: image.path })

      const selectedTypeIndex = _findIndex(this.selectedObservationTypes, { slug: 'photographed' })

      if (!this.form.photos.length && selectedTypeIndex >= 0) {
        const selectedObservationTypes = this.selectedObservationTypes

        selectedObservationTypes.splice(selectedTypeIndex, 1)

        this.selectedObservationTypes = selectedObservationTypes
      }
    },

    /**
     * Add/remove cropping information.
     *
     * @param {Object} image
     */
    onPhotoCropped(croppedImage) {
      const photoIndex = _findIndex(this.form.photos, { path: croppedImage.path })

      if (photoIndex >= 0) {
        const photo = _cloneDeep(this.form.photos[photoIndex])

        photo.crop = croppedImage.crop

        this.form.photos.splice(photoIndex, 1, photo)
      }
    },

    /**
     * Get observation photo attribute.
     *
     * @param  {Number} [photoIndex=0]
     * @param  {String} [attribute='url']
     * @return {String}
     */
    getObservationPhotoAttribute(photoIndex = 0, attribute = 'url') {
      let value = _get(this.observation, `photos.${photoIndex}.${attribute}`, '')

      if (attribute === 'url' && value) {
        const updated = dayjs(_get(this.observation, `photos.${photoIndex}.updated_at`, null))

        value += updated.isValid() ? `?v=${updated.unix()}` : ''
      }

      return value
    },

    /**
     * Attributes to keep after submit without redirect.
     *
     * @return {Array}
     */
    getAttributesToKeep() {
      return [
        'location', 'accuracy', 'elevation', 'latitude', 'longitude',
        'year', 'month', 'day', 'project', 'observer', 'observed_by',
        'observed_by_id', 'data_license', 'image_license',
      ]
    },

    /**
     * Set tag search.
     * @param {String} value
     */
    onTypeTyping(value) {
      this.observationTypeSearch = value
    },

    /**
     * Handle removing tags with backspace.
     */
    onTypeBackspace() {
      if (this.shouldClearType) {
        this.form.observation_types_ids.splice(-1, 1)
        this.shouldClearType = false
      } else if (!this.observationTypeSearch) {
        this.shouldClearType = true
      }
    },

    /**
     * Add observation type to selections.
     *
     * @param  {Object} type
     */
    pushSelectedObservationType(type) {
      const selectedObservationTypes = this.selectedObservationTypes

      selectedObservationTypes.push(type)

      this.selectedObservationTypes = selectedObservationTypes
    },

    /**
     * Ask the user to use EXIF data to populate the fields.
     *
     * @param  {Object} image
     */
    promptToExtractExifData(image) {
      if (this.exifExtracted || !image.exif) return

      this.$buefy.dialog.confirm({
        message: this.extractExifMessage(image).replace(/\n/g, '<br>'),
        cancelText: this.trans('No'),
        confirmText: this.trans('Yes'),
        onConfirm: () => { this.fillFromExif(image) },
        onCancel: () => { this.exifExtracted = true }
      })
    },

    /**
     * Format message to use EXIF data from image.
     */
    extractExifMessage(image) {
      const data = this.extractExifData(image)

      return [
        this.trans('Use data from photo to fill the form?') + "\n",
        ...Object.keys(data).map(key => `${this.trans('labels.field_observations.'+key)}: ${data[key]}`)
      ].join("\n")
    },

    /**
     * Extract EXIF data from image.
     */
    extractExifData(image) {
      const data = {}

      for (let exif in image.exif) {
        let value = image.exif[exif]

        if (value) {
         data[exif] = value
        }
      }

      return data
    },

    /**
     * Fill the fields with EXIF data.
     *
     * @param  {Object} image
     */
    fillFromExif(image) {
      const data = this.extractExifData(image)

      for (const exif in data) {
        this.form[exif] = data[exif]
      }

      this.exifExtracted = true
    },

    /**
     * Select observer.
     */
    onObserverSelect(user) {
      this.form.observed_by = user || null
      this.form.observed_by_id = user ? user.id : null
      this.form.observer = user ? user.full_name : null
    },

    /**
     * Select identifier.
     */
    onIdentifierSelect(user) {
      this.form.identified_by = user || null
      this.form.identified_by_id = user ? user.id : null
      this.form.identifier = user ? user.full_name : null
    },

    /**
     * Set default observation type.
     */
    setDefaultObservationType() {
      if (!this.selectedObservationTypes.length) {
        this.pushSelectedObservationType(
          _find(this.availableObservationTypes, { slug: 'observed' })
        )
      }
    },

    /**
     * Update identifier based on identification change.
     */
    updateIdentifier() {
      let identifier = this.observation.identified_by

      if (this.identificationChanged) {
        identifier = this.isIdentified ? window.App.User : null
      }

      this.onIdentifierSelect(identifier)
    },

    /**
     * Change photo license.
     *
     * @param {Number} photoIndex
     * @param {Number} license
     */
    onLicenseChanged(photoIndex, license) {
      const photo = _cloneDeep(this.form.photos[photoIndex])

      photo.license = license

      this.form.photos[photoIndex] = photo
    },

    /**
     * Add uploaded microphotography photo to the form.
     *
     * @param {Object} image
     */
    onMicrophotographyPhotoUploaded(image) {
      this.form.microphotography_photos.push({
        path: image.path,
        crop: image.crop,
        license: image.license
      })
    },

    /**
     * Remove microphotography photo from form.
     *
     * @param {Object} image
     */
    onMicrophotographyPhotoRemoved(image) {
      _remove(this.form.microphotography_photos, { path: image.path })
    },

    /**
     * Add/remove cropping information for microphotography photo.
     *
     * @param {Object} croppedImage
     */
    onMicrophotographyPhotoCropped(croppedImage) {
      const photoIndex = _findIndex(this.form.microphotography_photos, { path: croppedImage.path })

      if (photoIndex >= 0) {
        const photo = _cloneDeep(this.form.microphotography_photos[photoIndex])

        photo.crop = croppedImage.crop

        this.form.microphotography_photos.splice(photoIndex, 1, photo)
      }
    },

    /**
     * Change microphotography photo license.
     *
     * @param {Number} photoIndex
     * @param {Number} license
     */
    onMicrophotographyLicenseChanged(photoIndex, license) {
      const photo = _cloneDeep(this.form.microphotography_photos[photoIndex])

      photo.license = license

      this.form.microphotography_photos[photoIndex] = photo
    },

    /**
     * Get microphotography photo attribute.
     *
     * @param  {Number} [photoIndex=0]
     * @param  {String} [attribute='url']
     * @return {String}
     */
    getMicrophotographyPhotoAttribute(photoIndex = 0, attribute = 'url') {
      let value = _get(this.observation, `microphotography_photos.${photoIndex}.${attribute}`, '')

      if (attribute === 'url' && value) {
        const updated = dayjs(_get(this.observation, `microphotography_photos.${photoIndex}.updated_at`, null))

        value += updated.isValid() ? `?v=${updated.unix()}` : ''
      }

      return value
    }
  }
}
</script>
