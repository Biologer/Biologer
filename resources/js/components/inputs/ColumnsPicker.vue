<template>
  <sortable-list v-model="allColumns" class="columns-picker">
    <template v-slot="{ items }">
      <div class="panel">
        <div class="panel-heading">
          <b-checkbox :model-value="allChecked" @update:model-value="checkAll" />{{ title }}
        </div>
        <sortable-item v-for="(item) in items" :key="item.value">
          <div class="panel-block">
            <b-checkbox
              v-model="checkedColumns"
              :disabled="item.required"
              :required="item.required"
              :native-value="item.value"
            >
              {{ item.label }}
            </b-checkbox>

            <sortable-handle v-if="sortable">
              <b-icon icon="arrows-v" size="is-small"/>
            </sortable-handle>
          </div>
        </sortable-item>
      </div>
    </template>
  </sortable-list>
</template>

<script>
import _uniq from 'lodash/uniq'
import { SortableHandle, SortableItem, SortableList } from '../sortable'

export default {
  name: 'nzColumnsPicker',

  components: {
    SortableHandle, SortableItem, SortableList
  },

  props: {
    modelValue: {
      type: Array,
      default: () =>[]
    },

    columns: {
      type: Array,
      required: true
    },

    title: {
      type: String,
      default: () => 'Columns'
    },

    sortable: {
      type: Boolean,
      default: () => true
    }
  },

  data() {
    return {
      allColumns: this.columns,
      checkedColumns: _uniq(this.modelValue.concat(this.columns.filter((column) => column.required).map((column) => column.value))),
    }
  },

  computed: {
    allChecked() {
      return this.checkedColumns.length && this.checkedColumns.length === this.columns.length
    },

    checked() {
      return this.allColumns.map((column) => column.value)
        .filter((column) => this.checkedColumns.includes(column))
    },

    required() {
      return this.allColumns.filter((column) => column.required)
    }
  },

  watch: {
    checked: {
      immediate: true,
      handler() {
        this.$emit('update:modelValue', this.checked)
      }
    }
  },

  methods: {
    checkAll(checked) {
      if (checked) {
        this.checkedColumns = this.allColumns.map((column) => column.value)
      } else {
        this.checkedColumns = this.required.map((column) => column.value)
      }
    }
  }
}
</script>

<style lang="scss">
  .columns-picker {
    :focus {
      outline: none;
    }

    .panel-block {
      &:hover {
        cursor: default;
      }

      justify-content: space-between;
    }

    .panel-heading {
      align-items: center;
      display: flex;
      font-size: 1rem;
      padding: 0.5em 0.75em;

      .checkbox {
        margin-right: 0.0em;
      }
    }

    .sortable-handle {
      &:hover {
        cursor: move;
      }
    }

    .b-checkbox {
      input[type="checkbox"][disabled] + .check {
          opacity: 0.5;
      }
    }
  }
</style>
