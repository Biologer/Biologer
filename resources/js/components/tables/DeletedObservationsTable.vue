<template>
  <div class="deleted-observations-table">
    <div class="level" v-if="!coordinated">
      <div class="level-left"></div>

      <div class="level-right">
        <div class="level-item">
          <button
            type="button"
            class="button is-primary is-touch-full"
            :class="{'is-loading': restoring}"
            :disabled="!checkedRows.length"
            @click="confirmRestore(checkedIds)"
          >
            <b-icon icon="undo" />

            <span>{{ trans('buttons.restore') }}</span>
          </button>
        </div>
      </div>
    </div>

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
      default-sort-direction="desc"
      :default-sort="[sortField, sortOrder]"
      @sort="onSort"

      mobile-cards

      checkable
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

      <b-table-column v-if="isFieldObservation" field="taxon_name" :label="trans('labels.field_observations.taxon')" sortable>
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

      <b-table-column v-if="isTransectCount" field="name" :label="trans('labels.transect_count_observations.name')" sortable>
        <template #default="{ row }">
          {{ row.name }}
        </template>
        <template #header="{ column }">
          <nz-sortable-column-header :column="column" :sort="{ field: sortField, order: sortOrder }" />
        </template>
      </b-table-column>

      <b-table-column v-if="hasDate" field="year" :label="trans('labels.field_observations.year')" numeric sortable>
        <template #default="{ row }">
          {{ row.year }}
        </template>
        <template #header="{ column }">
          <nz-sortable-column-header :column="column" :sort="{ field: sortField, order: sortOrder }" />
        </template>
      </b-table-column>

      <b-table-column v-if="isLiteratureObservation" field="original_identification" :label="trans('labels.literature_observations.taxon')">
        <template #default="{ row }">
          <div v-if="row.taxon">
            {{ row.taxon.name }}
            {{ row.taxon.author }}
          </div>
          <div v-else>
            {{ row.original_identification }}
          </div>
        </template>
      </b-table-column>

      <b-table-column v-if="hasDate" field="month" :label="trans('labels.field_observations.month')" numeric sortable>
        <template #default="{ row }">
          {{ row.month }}
        </template>
        <template #header="{ column }">
          <nz-sortable-column-header :column="column" :sort="{ field: sortField, order: sortOrder }" />
        </template>
      </b-table-column>

      <b-table-column v-if="hasDate" field="day" :label="trans('labels.field_observations.day')" numeric sortable>
        <template #default="{ row }">
          {{ row.day }}
        </template>
        <template #header="{ column }">
          <nz-sortable-column-header :column="column" :sort="{ field: sortField, order: sortOrder }" />
        </template>
      </b-table-column>

      <b-table-column v-if="showObserverColumn" field="observer" :label="trans('labels.field_observations.observer')" :sortable="isFieldObservation">
        <template #default="{ row }">
          {{ row.observer }}
        </template>
        <template #header="{ column }">
          <nz-sortable-column-header :column="column" :sort="{ field: sortField, order: sortOrder }" />
        </template>
      </b-table-column>

      <b-table-column field="deleted_at" :label="trans('labels.deleted_at')">
        <template #default="{ row }">
          {{ formatDateTime(row.deleted_at) }}
        </template>
      </b-table-column>

      <b-table-column width="150" numeric v-slot="{ row }">
        <a :href="viewLink(row)" v-if="viewRoute" :title="trans('buttons.view')"><b-icon icon="eye" /></a>

        <nz-observation-activity-log-button
          :type="type"
          :url="activityUrl(row)"
          class="mx-2"
        ></nz-observation-activity-log-button>

        <a @click="confirmRestore([row.id])" :title="trans('buttons.restore')"><b-icon icon="undo" /></a>
      </b-table-column>

      <template #empty>
        <section class="section">
          <div class="content has-text-grey has-text-centered">
            <p>{{ empty }}</p>
          </div>
        </section>
      </template>
    </b-table>
  </div>
</template>

<script>
import dayjs from '@/dayjs'
import PersistentTableMixin from '@/mixins/PersistentTableMixin'
import NzPerPageSelect from '@/components/table/PerPageSelect'
import NzSortableColumnHeader from '@/components/table/SortableColumnHeader'

export default {
  name: 'nzDeletedObservationsTable',

  mixins: [PersistentTableMixin],

  components: {
    NzPerPageSelect,
    NzSortableColumnHeader
  },

  inject: {
    // The coordinator is provided by the NzDeletedObservationsList
    // wrapper, which renders the page level actions menu. When the
    // table is used outside of the wrapper, it falls back to its own
    // restore button.
    deletedObservationsCoordinator: {
      default: null
    }
  },

  props: {
    // One of: field_observation, timed_count, transect_count.
    type: {
      type: String,
      required: true
    },
    listRoute: {
      type: String,
      required: true
    },
    restoreRoute: {
      type: String,
      required: true
    },
    activityRoute: {
      type: String,
      required: true
    },
    viewRoute: String,
    perPageOptions: {
      type: Array,
      default() {
        return [15, 30, 50, 100]
      },
      validator: value => value.length
    },
    empty: {
      type: String,
      default: 'No data...'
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
      checkedRows: [],
      restoring: false
    }
  },

  computed: {
    coordinated() {
      return !!this.deletedObservationsCoordinator
    },

    isFieldObservation() {
      return this.type === 'field_observation'
    },

    isTransectCount() {
      return this.type === 'transect_count'
    },

    hasDate() {
      return this.isFieldObservation || this.type === 'timed_count'
    },

    isLiteratureObservation() {
      return this.type === 'literature_observation'
    },

    showObserverColumn() {
      return this.isFieldObservation || this.type === 'timed_count'
    },

    checkedIds() {
      return this.checkedRows.map(row => row.id)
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

  watch: {
    checkedRows(rows) {
      if (this.deletedObservationsCoordinator) {
        this.deletedObservationsCoordinator.setChecked(this.type, rows.map((row) => row.id))
      }
    }
  },

  created() {
    this.restoreState()
    this.loadAsyncData()

    if (this.deletedObservationsCoordinator) {
      this.deletedObservationsCoordinator.register(this.type, (ids) => this.restore(ids))
    }
  },

  unmounted() {
    if (this.deletedObservationsCoordinator) {
      this.deletedObservationsCoordinator.unregister(this.type)
    }
  },

  methods: {
    getPersistantKeys() {
      return ['sortField', 'sortOrder', 'perPage', 'page']
    },

    loadAsyncData() {
      this.loading = true
      this.checkedRows = []

      return axios.get(route(this.listRoute, this.type).withQuery({
        sort_by: this.sortBy,
        page: this.page,
        per_page: this.perPage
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

    onPageChange(page) {
      this.page = page

      this.saveState()

      this.loadAsyncData()
    },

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

    activityUrl(row) {
      return route(this.activityRoute, [this.type, row.id])
    },

    viewLink(row) {
      return this.viewRoute ? route(this.viewRoute, row.id) : null
    },

    formatDateTime(dateTime) {
      const d = dayjs(dateTime)
      return d.isValid() ? d.format('D.M.YYYY HH:mm') : ''
    },

    confirmRestore(ids) {
      this.$buefy.dialog.confirm({
        message: this.trans('You are about to restore checked observations.<br/>Those of them that cannot be restored, will not be restored.'),
        confirmText: this.trans('buttons.restore'),
        cancelText: this.trans('buttons.cancel'),
        type: 'is-primary',
        onConfirm: () => { this.restore(ids) }
      })
    },

    restore(ids) {
      this.restoring = true

      return axios.post(route(this.restoreRoute, this.type), { ids }).then(() => {
        this.checkedRows = []
        this.restoring = false

        this.$buefy.toast.open({
          message: this.trans('Observations have been restored'),
          type: 'is-success'
        })

        this.loadAsyncData()
      }, () => {
        this.restoring = false

        this.$buefy.toast.open({
          message: this.trans('Observations cannot be restored'),
          type: 'is-danger',
          duration: 5000
        })
      })
    }
  }
}
</script>