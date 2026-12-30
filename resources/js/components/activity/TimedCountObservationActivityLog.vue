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
import ActivityTimedCountObservationCreated from './TimedCountObservationCreated'
import ActivityTimedCountObservationDeleted from './TimedCountObservationDeleted'
import ActivityTimedCountObservationRestored from './TimedCountObservationRestored'
import ActivityTimedCountObservationUpdated from './TimedCountObservationUpdated'

export default {
  name: 'nzTimedCountObservationActivityLog',

  components: {
    [ActivityTimedCountObservationCreated.name]: ActivityTimedCountObservationCreated,
    [ActivityTimedCountObservationDeleted.name]: ActivityTimedCountObservationDeleted,
    [ActivityTimedCountObservationRestored.name]: ActivityTimedCountObservationRestored,
    [ActivityTimedCountObservationUpdated.name]: ActivityTimedCountObservationUpdated
  },

  props: {
    activities: {
      type: Array,
      default: () => []
    }
  },

  methods: {
    chooseActivityComponent(activity) {
      return `nz-activity-timed-count-observation-${activity.description.split('_').join('-')}`
    }
  }
}
</script>
