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
    const slot = this.$slots.default({
      items: this.modelValue,
    })

    // In Vue 3 a component rendering a fragment has no usable $el (it is an
    // empty text node), which breaks mounting @shopify/draggable on it and
    // attribute (class) fallthrough. If the slot provides a single element,
    // return it directly so it becomes this component's root element.
    return slot.length === 1 ? slot[0] : this.$createElement('div', slot)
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
