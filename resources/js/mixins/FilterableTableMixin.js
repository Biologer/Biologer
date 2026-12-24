export default {
  data() {
    return {
      showFilter: false,
      filter: this.filterDefaults(),
      newFilter: this.filterDefaults(),
      filterIsActive: false,
    }
  },

  methods: {
    filterDefaults() {
      return {}
    },

    clearFilter() {
      this.newFilter = this.filterDefaults()

      this.applyFilter(false)
    },

    applyFilter(filterIsActive = true) {
      let reload = false

      Object.keys(this.newFilter).forEach((field) => {
        if (this.filter[field] !== this.newFilter[field]) {
          reload = true
        }

        this.filter[field] = this.newFilter[field]
      })

      this.filterIsActive = filterIsActive

      if (reload) {
        // Vue 3 removed the instance event bus ($on/$emit for self-listening).
        // Tables implement onFilterChanged() instead of listening for a
        // self-emitted 'filter' event.
        if (typeof this.onFilterChanged === 'function') {
          this.onFilterChanged()
        }
      }
    }
  }
}
