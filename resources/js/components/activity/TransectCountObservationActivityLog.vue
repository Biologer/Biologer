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
import ActivityTransectCountObservationCreated from './TransectCountObservationCreated'
import ActivityTransectCountObservationDeleted from './TransectCountObservationDeleted'
import ActivityTransectCountObservationRestored from './TransectCountObservationRestored'
import ActivityTransectCountObservationUpdated from './TransectCountObservationUpdated'

export default {
  name: 'nzTransectCountObservationActivityLog',

  components: {
    [ActivityTransectCountObservationCreated.name]: ActivityTransectCountObservationCreated,
    [ActivityTransectCountObservationDeleted.name]: ActivityTransectCountObservationDeleted,
    [ActivityTransectCountObservationRestored.name]: ActivityTransectCountObservationRestored,
    [ActivityTransectCountObservationUpdated.name]: ActivityTransectCountObservationUpdated
  },

  props: {
    activities: {
      type: Array,
      default: () => []
    }
  },

  methods: {
    chooseActivityComponent(activity) {
      return `nz-activity-transect-count-observation-${activity.description.split('_').join('-')}`
    }
  }
}
</script>