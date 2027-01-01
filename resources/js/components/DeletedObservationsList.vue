<template>
  <div class="deleted-observations-list">
    <div class="level">
      <div class="level-left"></div>

      <div class="level-right">
        <div class="level-item">
          <b-dropdown position="is-bottom-left">
            <template v-slot:trigger>
              <button
                type="button"
                class="button is-touch-full"
                :class="{'is-loading': restoring}"
              >
                <span>{{ trans('labels.actions') }}</span>

                <span class="icon has-text-grey">
                  <i class="fa fa-angle-down"></i>
                </span>
              </button>
            </template>

            <b-dropdown-item
              :disabled="!hasChecked"
              @click="confirmRestore"
            >
              <b-icon icon="undo" class="has-text-primary" />

              <span>{{ trans('buttons.restore') }}</span>
            </b-dropdown-item>
          </b-dropdown>
        </div>
      </div>
    </div>

    <slot />
  </div>
</template>

<script>
export default {
  name: 'nzDeletedObservationsList',

  data() {
    return {
      // Maps the observation type to the checked ids and the restore
      // function of the corresponding table.
      tables: {},
      restoring: false
    }
  },

  provide() {
    return {
      deletedObservationsCoordinator: {
        register: (type, restore) => {
          this.tables[type] = { ids: [], restore }
        },
        setChecked: (type, ids) => {
          if (this.tables[type]) {
            this.tables[type].ids = ids
          }
        },
        unregister: (type) => {
          delete this.tables[type]
        }
      }
    }
  },

  computed: {
    hasChecked() {
      return Object.values(this.tables).some((table) => table.ids.length)
    }
  },

  methods: {
    confirmRestore() {
      this.$buefy.dialog.confirm({
        message: this.trans('You are about to restore checked observations.<br/>Those of them that cannot be restored, will not be restored.'),
        confirmText: this.trans('buttons.restore'),
        cancelText: this.trans('buttons.cancel'),
        type: 'is-primary',
        onConfirm: () => { this.restore() }
      })
    },

    restore() {
      this.restoring = true

      const tables = Object.values(this.tables).filter((table) => table.ids.length)

      Promise.all(tables.map((table) => table.restore(table.ids))).finally(() => {
        this.restoring = false
      })
    }
  }
}
</script>