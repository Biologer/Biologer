<template>
  <div class="activity-log">
    <component
      v-for="activity in activities"
      :key="activity.id"
      :is="chooseActivityComponent(activity)"
      :activity="activity"
    />
  </div>
</template>

<script>
import ActivityFieldObservationApproved from './FieldObservationApproved'
import ActivityFieldObservationCreated from './FieldObservationCreated'
import ActivityFieldObservationDeleted from './FieldObservationDeleted'
import ActivityFieldObservationMarkedUnidentifiable from './FieldObservationMarkedUnidentifiable'
import ActivityFieldObservationMovedToPending from './FieldObservationMovedToPending'
import ActivityFieldObservationRestored from './FieldObservationRestored'
import ActivityFieldObservationUpdated from './FieldObservationUpdated'

export default {
  name: 'nzFieldObservationActivityLog',

  components: {
    [ActivityFieldObservationApproved.name]: ActivityFieldObservationApproved,
    [ActivityFieldObservationCreated.name]: ActivityFieldObservationCreated,
    [ActivityFieldObservationDeleted.name]: ActivityFieldObservationDeleted,
    [ActivityFieldObservationMarkedUnidentifiable.name]: ActivityFieldObservationMarkedUnidentifiable,
    [ActivityFieldObservationMovedToPending.name]: ActivityFieldObservationMovedToPending,
    [ActivityFieldObservationRestored.name]: ActivityFieldObservationRestored,
    [ActivityFieldObservationUpdated.name]: ActivityFieldObservationUpdated
  },

  props: {
    activities: {
      type: Array,
      default: () => []
    }
  },

  methods: {
    chooseActivityComponent(activity) {
      return `nz-activity-field-observation-${activity.description.split('_').join('-')}`
    }
  }
}
</script>
