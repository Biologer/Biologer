<template>
  <div class="modal-card group-taxa-search">
    <header class="modal-card-head">
      <p class="modal-card-title">{{ trans('navigation.find_in_group') }}</p>
    </header>

    <section class="modal-card-body">
      <nz-taxon-autocomplete
        v-model="name"
        @select="onTaxonSelect"
        autofocus
        :url="url"
        :label="trans('labels.field_observations.taxon')"
        :placeholder="trans('labels.field_observations.search_for_taxon')"
        @enter="visitLink"
      />
    </section>

    <footer class="modal-card-foot" style="justify-content: flex-end">
      <a :href="link" class="button is-primary" :disabled="!link || undefined">
        <i class="fa fa-arrow-right" />
      </a>
    </footer>
  </div>
</template>

<script>
import NzTaxonAutocomplete from '@/components/inputs/TaxonAutocomplete'

export default {
  name: 'nzGroupTaxaSearch',

  components: {
    NzTaxonAutocomplete
  },

  props: {
    group: {
      type: Number,
      required: true
    }
  },

  data() {
    return {
      name: '',
      selected: null
    }
  },

  computed: {
    link() {
      if (!this.selected) {
        return null;
      }

      // Genera are displayed on the public taxon page, which aggregates
      // records of the whole genus and lists its species.
      if (this.selected.rank === 'genus') {
        return route('taxa.show', { taxon: this.selected.id });
      }

      return this.selected.first_species_id ? route('groups.species.show', {
        group: this.group,
        species: this.selected.first_species_id
      }) : null;
    },

    url() {
      return route('api.groups.taxa.index', { group: this.group });
    }
  },

  methods: {
    onTaxonSelect(taxon) {
      this.selected = taxon;
    },

    visitLink() {
      if (this.link) {
        window.location.href = this.link;
      }
    }
  }
}
</script>
