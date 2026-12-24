<template>
  <b-field>
    <b-select
      :model-value="modelValue"
      @update:model-value="$emit('update:modelValue', $event)"
      placeholder="Per page"
    >
      <option
        v-for="(option, index) in options"
        :value="option"
        :key="index"
        v-text="option"
      />
    </b-select>
  </b-field>
</template>
<script>
export default {
  name: 'nzPerPageSelect',

  props: {
    modelValue: Number,
    options: Array,
  },

  emits: ['update:modelValue']
}
</script>
