<template>
  <div class="transect-visit-field-observations-table">
    <div class="level">
      <div class="level-left">
        <div class="level-item">
          <button
            type="button"
            class="button is-touch-full"
            @click="showFilter = !showFilter"
          >
            <b-icon
              icon="filter"
              :size="filterIsActive ? null : 'is-small'"
              :class="[filterIsActive ? 'has-text-primary' : 'has-text-grey']"
            />

            <span>{{ trans('buttons.filters') }}</span>
          </button>
        </div>
      </div>

      <div class="level-right" v-if="hasActions">
        <div class="level-item">
          <b-dropdown position="is-bottom-left">
            <template v-slot:trigger>
<button
              class="button is-touch-full"
             
              :class="{'is-loading': actionRunning}"
            >
              <span>{{ trans('labels.actions') }}</span>

              <span class="icon has-text-grey">
                <i class="fa fa-angle-down"></i>
              </span>
            </button>
</template>

            <b-dropdown-item
              :disabled="!checkedRows.length"
              @click="confirmApprove"
              v-if="approvable"
            >
              <b-icon icon="check" class="has-text-success" />

              <span>{{ trans('buttons.approve') }}</span>
            </b-dropdown-item>

            <b-dropdown-item
              :disabled="!checkedRows.length"
              @click="confirmMarkingAsUnidentifiable"
              v-if="markableAsUnidentifiable"
            >
              <b-icon icon="times" class="has-text-danger" />

              <span>{{ trans('buttons.unidentifiable') }}</span>
            </b-dropdown-item>

            <b-dropdown-item
              :disabled="!checkedRows.length"
              @click="confirmMoveToPending"
              v-if="movableToPending"
            >
              <b-icon icon="question" class="has-text-warning" />

              <span>{{ trans('buttons.move_to_pending') }}</span>
            </b-dropdown-item>

            <b-dropdown-item
              @click="openExportModal"
              v-if="exportable"
            >
              <b-icon icon="download" class="has-text-grey" />

              <span>{{ trans('buttons.export') }}</span>
            </b-dropdown-item>

            <b-dropdown-item
              :disabled="!checkedRows.length"
              @click="confirmBatchDelete"
              v-if="deletable"
            >
              <b-icon icon="trash" class="has-text-danger" />

              <span>{{ trans('buttons.delete') }}</span>
            </b-dropdown-item>
          </b-dropdown>
        </div>
      </div>
    </div>

    <b-collapse :model-value="showFilter" class="mt-4">
      <form @submit.prevent="applyFilter">
        <div class="columns is-multiline">
          <div class="column is half">
            <nz-taxon-autocomplete
              @select="onTaxonSelect"
              v-model="newFilter.taxon"
              :taxon="newFilter.selectedTaxon"
              :label="trans('labels.field_observations.taxon')"
              :placeholder="trans('labels.field_observations.search_for_taxon')"
            />
            <b-checkbox v-model="newFilter.includeChildTaxa">{{ trans('labels.field_observations.include_lower_taxa') }}</b-checkbox>
            <b-checkbox v-model="newFilter.withoutTaxon">{{ trans('labels.field_observations.without_taxon') }}</b-checkbox>
          </div>

          <b-field :label="trans('labels.field_observations.date')" class="column is-half">
            <b-field expanded grouped>
              <b-field expanded>
                <b-input
                  :placeholder="trans('labels.field_observations.year')"
                  v-model="newFilter.year"
                />
              </b-field>

              <b-field expanded>
                <b-select
                  :placeholder="trans('labels.field_observations.month')"
                  v-model="newFilter.month"
                  expanded
                >
                  <option :value="null"></option>

                  <option v-for="(month, index) in months" :key="index" :value="(index + 1)" v-text="month"></option>
                </b-select>
              </b-field>

              <b-field expanded>
                <b-select
                  :placeholder="trans('labels.field_observations.day')"
                  v-model="newFilter.day"
                  expanded
                >
                  <option :value="null"></option>

                  <option v-for="day in days" :value="day" :key="day" v-text="day"></option>
                </b-select>
              </b-field>
            </b-field>
          </b-field>

          <nz-user-autocomplete
            v-if="showObserver"
            class="column is-half"
            v-model="newFilter.observer"
            :label="trans('labels.field_observations.observer')"
            placeholder=""
          />

          <b-field :label="trans('labels.field_observations.project')" class="column is-half">
            <b-input v-model="newFilter.project" expanded />
          </b-field>

          <b-field :label="trans('labels.id')" class="column is-one-fifth">
            <b-input v-model="newFilter.id" expanded />
          </b-field>

          <b-field :label="trans('labels.field_observations.status')" class="column is-one-fifth" v-if="showStatus">
            <b-select v-model="newFilter.status" expanded>
              <option :value="null"></option>
              <option
                v-for="(status, index) in ['approved', 'unidentifiable', 'pending']"
                :value="status"
                :key="index"
                v-text="trans(`labels.field_observations.statuses.${status}`)">
              </option>
            </b-select>
          </b-field>

          <b-field :label="trans('labels.field_observations.photos')" class="column is-one-fifth">
            <b-select v-model="newFilter.photos" expanded>
              <option :value="null"></option>
              <option value="yes">{{ trans('Yes') }}</option>
              <option value="no">{{ trans('No') }}</option>
            </b-select>
          </b-field>

          <b-field :label="trans('labels.field_observations.life_stage')" class="column is-one-fifth">
            <b-select v-model="newFilter.stage" expanded>
              <option :value="null"></option>
              <option
                v-for="stage in stages"
                :value="stage.id"
                :key="stage.id"
                v-text="trans(`stages.${stage.name}`)">
              </option>
            </b-select>
          </b-field>

          <b-field :label="trans('labels.field_observations.mgrs10k')" class="column is-one-fifth">
            <b-input v-model="newFilter.mgrs10k" expanded />
          </b-field>
        </div>

        <button type="submit" class="button is-primary is-outlined">{{ trans('buttons.apply') }}</button>
        <button type="button" class="button" @click="clearFilter">{{ trans('buttons.clear') }}</button>
      </form>
    </b-collapse>

    <hr>

    <b-table
      :data="data"
      :loading="loading"

      paginated
      backend-pagination
      :total="total"
      :per-page="perPage"
      :current-page="page"
      @page-change="onPageChange"
      pagination-position="both"

      backend-sorting
      default-sort-direction="asc"
      :default-sort="[sortField, sortOrder]"
      @sort="onSort"

      detailed
      mobile-cards

      :checkable="hasActions"
      v-model:checked-rows="checkedRows"
    >
      <template #top-left>
        <div class="level-item">
          <nz-per-page-select :model-value="perPage" @update:model-value="onPerPageChange" :options="perPageOptions" />
        </div>
        <div class="level-item">{{ showing }}</div>
      </template>
      <template #bottom-left>
        <div class="level-item">
          <nz-per-page-select :model-value="perPage" @update:model-value="onPerPageChange" :options="perPageOptions" />
        </div>
        <div class="level-item">{{ showing }}</div>
      </template>

      <b-table-column field="id" :label="trans('labels.id')" width="40" numeric sortable>
        <template #default="{ row }">
          {{ row.id }}
        </template>
        <template #header="{ column }">
          <nz-sortable-column-header :column="column" :sort="{ field: sortField, order: sortOrder }" />
        </template>
      </b-table-column>

      <b-table-column field="taxon_name" :label="trans('labels.field_observations.taxon')" sortable>
        <template #default="{ row }">
          <div v-if="row.taxon">
            {{ row.taxon.name }}
            {{ row.taxon.author }}
          </div>
          <div v-else>
            <span>
              {{ row.taxon_suggestion }}
            </span>
            <b-icon v-if="!row.taxon" icon="question" size="is-small" />
          </div>
        </template>
        <template #header="{ column }">
          <nz-sortable-column-header :column="column" :sort="{ field: sortField, order: sortOrder }" />
        </template>
      </b-table-column>

      <b-table-column field="year" :label="trans('labels.field_observations.year')" numeric sortable>
        <template #default="{ row }">
          {{ row.year }}
        </template>
        <template #header="{ column }">
          <nz-sortable-column-header :column="column" :sort="{ field: sortField, order: sortOrder }" />
        </template>
      </b-table-column>

      <b-table-column field="month" :label="trans('labels.field_observations.month')" numeric sortable>
        <template #default="{ row }">
          {{ row.month }}
        </template>
        <template #header="{ column }">
          <nz-sortable-column-header :column="column" :sort="{ field: sortField, order: sortOrder }" />
        </template>
      </b-table-column>

      <b-table-column field="day" :label="trans('labels.field_observations.day')" numeric sortable>
        <template #default="{ row }">
          {{ row.day }}
        </template>
        <template #header="{ column }">
          <nz-sortable-column-header :column="column" :sort="{ field: sortField, order: sortOrder }" />
        </template>
      </b-table-column>

      <b-table-column field="observer" :label="trans('labels.field_observations.observer')" sortable v-if="showObserver">
        <template #default="{ row }">
          {{ row.observer }}
        </template>
        <template #header="{ column }">
          <nz-sortable-column-header :column="column" :sort="{ field: sortField, order: sortOrder }" />
        </template>
      </b-table-column>

      <b-table-column field="status" :label="trans('labels.field_observations.status')" v-if="showStatus">
        <template #default="{ row }">
          <span :class="determineStatusClass(row.status)" :title="trans(`labels.field_observations.statuses.${row.status}`)">
            <b-icon :icon="determineStatusIcon(row.status)" />
          </span>
        </template>
        <template #header="{ column }">
          <nz-sortable-column-header :column="column" :sort="{ field: sortField, order: sortOrder }" />
        </template>
      </b-table-column>

      <b-table-column width="150" numeric v-slot="{ row }">
        <a @click="openImageModal(row.photos)" v-if="observationHasPhotos(row)"><b-icon icon="photo" /></a>

        <a @click="openActivityLogModal(row)" v-if="showActivityLog" :title="trans('Activity Log')"><b-icon icon="history" /></a>

        <a :href="viewLink(row)" v-if="viewRoute" :title="trans('buttons.view')"><b-icon icon="eye" /></a>

        <a :href="editLink(row)" v-if="editRoute" :title="trans('buttons.edit')"><b-icon icon="edit" /></a>

        <a @click="confirmRemove(row)" v-if="deleteRoute" :title="trans('buttons.delete')"><b-icon icon="trash" /></a>
      </b-table-column>

      <template #empty>
        <section class="section">
          <div class="content has-text-grey has-text-centered">
            <p>{{ empty }}</p>
          </div>
        </section>
      </template>

      <template #detail="{ row }">
        <article class="media">
          <figure class="media-left">
            <p class="image is-64x64" v-for="(photo, index) in row.photos" :key="photo.id">
              <img class="is-clickable" :src="photo.url" @click="openImageModal(row.photos, index)">
            </p>
          </figure>

          <div class="media-content">
            <div class="content">
              <template v-if="row.location">
                <strong>{{ row.location }}</strong><br>
              </template>

              <template v-if="row.latitude && row.longitude">
                <small>{{ row.latitude }}, {{ row.longitude }}</small><br>
              </template>

              <small>{{ row.mgrs10k.replace(/^[0-9]+[a-zA-Z]/, '$& ') }}</small><br>

              <small>{{ trans('labels.field_observations.elevation') }}: {{ row.elevation }}m</small><br>

              <small v-if="row.accuracy">{{ trans('labels.field_observations.accuracy') }}: {{ row.accuracy }}m</small>
            </div>
          </div>
        </article>
      </template>
    </b-table>

    <nz-image-modal :items="modalImages" v-model="modalImageIndex" @close="onCarouselClose"/>

    <b-modal :model-value="activityLog.length > 0" @close="activityLog = []" has-modal-card>
      <div class="modal-card">
        <div class="modal-card-head">
          <b-icon icon="history" />
          <p class="modal-card-title">{{ trans('Activity Log') }}</p>
        </div>
        <div class="modal-card-body">
          <nz-field-observation-activity-log :activities="activityLog" />
        </div>
      </div>
    </b-modal>

    <b-modal :model-value="showExportModal" @close="showExportModal = false" has-modal-card :can-cancel="[]">
      <nz-export-modal
        :checked="checkedIds"
        :filter="filter"
        :columns="exportColumns"
        :url="exportUrl"
        :sort="sortBy"
        @cancel="showExportModal = false"
        @done="onExportDone"
      />
    </b-modal>
  </div>
</template>

<script>
import _range from 'lodash/range'
import dayjs from '@/dayjs'
import FilterableTableMixin from '@/mixins/FilterableTableMixin'
import PersistentTableMixin from '@/mixins/PersistentTableMixin'
import ExportDownloadModal from '@/components/exports/ExportDownloadModal'
import NzImageModal from '@/components/ImageModal'
import NzTaxonAutocomplete from '@/components/inputs/TaxonAutocomplete'
import NzUserAutocomplete from '@/components/inputs/UserAutocomplete'
import NzPerPageSelect from '@/components/table/PerPageSelect'
import NzSortableColumnHeader from '@/components/table/SortableColumnHeader'
import NzExportModal from '@/components/exports/ExportModal'

export default {
  name: 'nzTimedCountFieldObservationsTable',

  mixins: [FilterableTableMixin, PersistentTableMixin],

  components: {
    NzImageModal,
    NzTaxonAutocomplete,
    NzUserAutocomplete,
    NzPerPageSelect,
    NzSortableColumnHeader,
    NzExportModal
  },

  props: {
      perPageOptions: {
          type: Array,
          default() {
              return [15, 30, 50, 100]
          },
          validator: value => value.length
      },
      listRoute: String,
      viewRoute: String,
      editRoute: String,
      deleteRoute: String,
      approveRoute: String,
      timedCountObservationId: {
        type: Number,
        required: true,
      },
      markAsUnidentifiableRoute: String,
      moveToPendingRoute: String,
      empty: {
          type: String,
          default: 'Nothing here.'
      },
      approvable: Boolean,
      markableAsUnidentifiable: Boolean,
      movableToPending: Boolean,
      deletable: Boolean,
      batchDeleteRoute: String,
      showStatus: Boolean,
      showActivityLog: Boolean,
      showObserver: Boolean,
      stages: {
        type: Array,
        default: () => []
      },
      exportUrl: String,
      exportColumns: {
        type: Array,
        default: () => []
      }
  },

  data() {
      return {
          data: [],
          total: 0,
          loading: false,
          sortField: 'id',
          sortOrder: 'desc',
          page: 1,
          perPage: this.perPageOptions[0],
          isImageModalActive: false,
          modalImages: [],
          modalImageIndex: 0,
          checkedRows: [],
          approving: false,
          markingAsUnidentifiable: false,
          movingToPending: false,
          deleting: false,
          activityLog: [],
          showExportModal: false
      }
  },

  computed: {
    months() {
      return dayjs.months()
    },

    days() {
      return _range(1, 32)
    },

    hasActions() {
      return this.approvable
        || this.markableAsUnidentifiable
        || this.movableToPending
        || this.deletable
        || this.exportable
    },

    actionRunning() {
      return this.approving || this.movingToPending || this.markingAsUnidentifiable || this.deleting
    },

    checkedIds() {
      return this.checkedRows.map(row => row.id)
    },

    exportable() {
      return !!(this.exportUrl && this.exportColumns.length)
    },

    sortBy() {
      return `${this.sortField}.${this.sortOrder}`
    },

    showing() {
      const to = this.page * this.perPage <= this.total
        ? this.page * this.perPage
        : this.total

      const from = this.page > 1 ? (this.page - 1) * this.perPage + 1 : 1

      return this.total ? this.trans('labels.tables.from_to_total', {
          total: this.total,
          from,
          to
      }) : '';
    }
  },

  created() {
    this.restoreState()
    this.loadAsyncData()

  },



  methods: {
    /**
     * Called by FilterableTableMixin when the applied filter changes.
     */
    onFilterChanged() {
      this.page = 1
      this.saveState()
      this.loadAsyncData()
    },
    /**
     * Filter to truncate string, accepts a length parameter
     */
    truncate(value, length) {
      return value.length > length
        ? value.substr(0, length) + '...'
        : value
    },

    formatDateTime(dateTime) {
      const d = dayjs(dateTime)
      return d.isValid() ? d.format('D.M.YYYY HH:mm') : ''
    },

    loadAsyncData() {
      this.loading = true
      this.checkedRows = []

      const { selectedTaxon, ...filter } = this.filter

      return axios.get(route(this.listRoute, this.timedCountObservationId).withQuery({
        ...filter,
        sort_by: this.sortBy,
        page: this.page,
        per_page:this.perPage,
      })).then(({ data: response }) => {
        this.data = response.data
        this.total = response.meta.total
        this.loading = false
      }, () => {
        this.data = []
        this.total = 0
        this.loading = false
      })
    },

    getPersistantKeys() {
      return [
        'sortField', 'sortOrder', 'perPage', 'page',
        'newFilter', 'filter', 'filterIsActive'
      ]
    },

    /*
     * Handle page-change event
     */
    onPageChange(page) {
      this.page = page

      this.saveState()

      this.loadAsyncData()
    },

    /*
     * Handle sort event
     */
    onSort(field, order) {
      this.sortField = field
      this.sortOrder = order

      this.saveState()

      this.loadAsyncData()
    },

    onPerPageChange(perPage) {
      if (perPage === this.perPage) return

      this.perPage = perPage

      this.saveState()

      this.loadAsyncData()
    },

    confirmRemove(row) {
      this.$buefy.dialog.confirm({
        message: this.trans('Are you sure you want to delete this record?'),
        confirmText: this.trans('buttons.delete'),
        cancelText: this.trans('buttons.cancel'),
        type: 'is-danger',
        onConfirm: () => { this.remove(row) }
      })
    },

    remove(row) {
      return axios.delete(route(this.deleteRoute, row.id)).then(response => {
        this.$buefy.toast.open({
          message: this.trans('Record deleted'),
          type: 'is-success'
        })

        this.loadAsyncData()
      }).catch(error => { console.error(error) })
    },

    editLink(row) {
      return route(this.editRoute, row.id)
    },

    viewLink(row) {
      return this.viewRoute ? route(this.viewRoute, row.id) : null
    },

    observationHasPhotos(observation) {
      return observation.photos.filter(photo => photo.url).length > 0
    },

    openImageModal(photos, open) {
      this.modalImageIndex = open
      this.modalImages = photos.map(photo => photo.url)
    },

    onCarouselClose() {
      this.modalImages = []
      this.modalImagesIndex = 0
    },

    confirmApprove() {
      this.$buefy.dialog.confirm({
        message: this.trans('You are about to approve checked observations.<br/>Those of them that cannot be approved, will not be approved.'),
        confirmText: this.trans('buttons.approve'),
        cancelText: this.trans('buttons.cancel'),
        type: 'is-primary',
        onConfirm: this.approve.bind(this)
      })
    },

    approve() {
      this.approving = true

      axios.post(route(this.approveRoute), {
        field_observation_ids: this.checkedRows.map(row => row.id)
      }).then(this.successfullyApproved).catch(this.failedToApprove)
    },

    successfullyApproved() {
      this.checkedRows = []
      this.approving = false

      this.$buefy.toast.open({
        message: this.trans('Observations have been approved'),
        type: 'is-success'
      })

      this.loadAsyncData()
    },

    failedToApprove(error) {
      this.approving = false

      this.$buefy.toast.open({
        message: this.trans('Observations cannot be approved'),
        type: 'is-danger',
        duration: 5000
      })
    },

    confirmBatchDelete() {
      this.$buefy.dialog.confirm({
        message: this.trans('You are about to delete checked observations.<br/>Those of them that cannot be deleted, will not be deleted.'),
        confirmText: this.trans('buttons.delete'),
        cancelText: this.trans('buttons.cancel'),
        type: 'is-danger',
        onConfirm: this.batchDelete.bind(this)
      })
    },

    batchDelete() {
      this.deleting = true

      axios.post(route(this.batchDeleteRoute), {
        field_observation_ids: this.checkedIds
      }).then(this.successfullyDeleted).catch(this.failedToDelete)
    },

    successfullyDeleted() {
      this.checkedRows = []
      this.deleting = false

      this.$buefy.toast.open({
        message: this.trans('Observations have been deleted'),
        type: 'is-success'
      })

      this.loadAsyncData()
    },

    failedToDelete(error) {
      this.deleting = false

      this.$buefy.toast.open({
        message: this.trans('Observations cannot be deleted'),
        type: 'is-danger',
        duration: 5000
      })
    },

    confirmMarkingAsUnidentifiable() {
      const dialog = this.$buefy.dialog.prompt({
        message: this.trans('You are about to mark checked observations as unidentifiable. What\'s the reason?'),
        confirmText: this.trans('buttons.mark_unidentifiable'),
        cancelText: this.trans('buttons.cancel'),
        type: 'is-warning',
        inputAttrs: {
          placeholder: this.trans('Reason'),
          required: true,
          maxlength: 255
        },
        onConfirm: this.markAsUnidentifiable.bind(this)
      })

      dialog.$nextTick(() => {
        this.validateReason(dialog)
      })
    },

    markAsUnidentifiable(reason) {
      this.markingAsUnidentifiable = true

      axios.post(route(this.markAsUnidentifiableRoute), {
        field_observation_ids: this.checkedRows.map(row => row.id),
        reason
      }).then(this.successfullyMarkedAsUnidentifiable)
      .catch(this.failedToMarkAsUnidentifiable)
    },

    successfullyMarkedAsUnidentifiable() {
      this.checkedRows = []
      this.markingAsUnidentifiable = false
      this.$buefy.toast.open({
        message: this.trans('Observations have been marked as unidentifiable'),
        type: 'is-success'
      })
      this.loadAsyncData()
    },

    failedToMarkAsUnidentifiable(error) {
      this.markingAsUnidentifiable = false
      this.$buefy.toast.open({
        message: this.trans('Some of the observations cannot be marked as unidentifiable'),
        type: 'is-danger',
        duration: 5000
      })
    },

    determineStatusIcon(status) {
      if (status === 'unidentifiable') {
        return 'times'
      }

      if (status === 'approved') {
        return 'check'
      }

      return 'question'
    },

    determineStatusClass(status) {
      if (status === 'unidentifiable') {
        return 'has-text-danger'
      }

      if (status === 'approved') {
        return 'has-text-success'
      }

      return 'has-text-info'
    },

    openActivityLogModal(row) {
      this.activityLog = row.activity
    },

    validateReason(dialog) {
      dialog.$refs.input.addEventListener('invalid', (e) => {
        e.target.setCustomValidity('')

        if (!e.target.validity.valid) {
          e.target.setCustomValidity(this.trans('This field is required and can contain max 255 chars.'))
        }
      })

      dialog.$refs.input.addEventListener('input', (e) => {
        dialog.validationMessage = null
      })
    },

    confirmMoveToPending() {
      const dialog = this.$buefy.dialog.prompt({
        message: this.trans('You are about to move checked observations to pending. What\'s the reason?'),
        confirmText: this.trans('buttons.move_to_pending'),
        cancelText: this.trans('buttons.cancel'),
        type: 'is-warning',
        inputAttrs: {
          placeholder: this.trans('Reason'),
          required: true,
          maxlength: 255
        },
        onConfirm: this.moveToPending.bind(this)
      })

      dialog.$nextTick(() => {
        this.validateReason(dialog)
      })
    },

    moveToPending(reason) {
      this.movingToPending = true

      axios.post(route(this.moveToPendingRoute), {
        field_observation_ids: this.checkedRows.map(row => row.id),
        reason
      }).then(this.successfullyMovedToPending).catch(this.failedToMoveToPending)
    },

    successfullyMovedToPending() {
      this.checkedRows = []
      this.movingToPending = false
      this.$buefy.toast.open({
        message: this.trans('Observations have been moved to pending'),
        type: 'is-success'
      })
      this.loadAsyncData()
    },

    failedToMoveToPending(error) {
      this.movingToPending = false
      this.$buefy.toast.open({
        message: this.trans('Whoops, looks like something went wrong.'),
        type: 'is-danger',
        duration: 5000
      })
      this.loadAsyncData()
    },

    filterDefaults() {
      return {
        status: null,
        stage: null,
        taxon: null,
        taxonId: null,
        year: null,
        month: null,
        day: null,
        photos: null,
        observer: null,
        includeChildTaxa: false,
        withoutTaxon: false,
        selectedTaxon: null,
        project: null,
        id: null,
        mgrs10k: null
      }
    },

    openExportModal() {
      this.showExportModal = true
    },

    onExportDone(finishedExport) {
      this.showExportModal = false

      if (finishedExport.url) {
        const modal = this.$buefy.modal.open({
          component: ExportDownloadModal,
          canCancel: [],
          hasModalCard: true,
          props: {
            url: finishedExport.url,
          },
          events: {
            // In Buefy 1 (Vue 3) events must be passed explicitly,
            // otherwise they are not forwarded from the modal's component.
            close: () => modal.close()
          }
        })
      } else {
        this.$buefy.toast.open({
          duration: 0,
          message: `Something's not good, also I'm on bottom`,
          type: 'is-danger'
        })
      }
    },

    onTaxonSelect(taxon) {
      this.newFilter.taxonId = taxon ? taxon.id : null
      this.newFilter.selectedTaxon = taxon
    }
  },

}
</script>
