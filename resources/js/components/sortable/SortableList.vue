<script>
import { Sortable } from '@shopify/draggable'

function move(items, oldIndex, newIndex) {
  const itemRemovedArray = [
    ...items.slice(0, oldIndex),
    ...items.slice(oldIndex + 1, items.length)
  ]

  return [
    ...itemRemovedArray.slice(0, newIndex),
    items[oldIndex],
    ...itemRemovedArray.slice(newIndex, itemRemovedArray.length)
  ]
}

export default {
  props: {
    modelValue: {
      required: true,
    },
    itemClass: {
      default: 'sortable-item',
    },
    handleClass: {
      default: 'sortable-handle',
    },
  },
  provide() {
    return {
      itemClass: this.itemClass,
      handleClass: this.handleClass,
    }
  },
  render() {
    return this.$slots.default({
      items: this.modelValue,
    })
  },
  mounted() {
    const sortable = new Sortable(this.$el, {
      draggable: `.${this.itemClass}`,
      handle: `.${this.handleClass}`,
      mirror: {
        constrainDimensions: true,
      },
    }).on('sortable:stop', ({ oldIndex, newIndex }) => {
      this.$emit('update:modelValue', move(this.modelValue, oldIndex, newIndex))
    })

    this.sortableInstance = sortable
  },

  beforeUnmount() {
    if (this.sortableInstance) {
      this.sortableInstance.destroy()
    }
  }
}
</script>
