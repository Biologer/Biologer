<template>
  <span>
    <a @click="openActivityLog" :title="trans('Activity Log')"><b-icon icon="history" /></a>

    <b-modal :model-value="showModal" @close="showModal = false" has-modal-card>
      <div class="modal-card">
        <div class="modal-card-head">
          <b-icon icon="history" />
          <p class="modal-card-title">{{ trans('Activity Log') }}</p>
        </div>
        <div class="modal-card-body">
          <component :is="activityLogComponent" :activities="activities" />
        </div>
      </div>
    </b-modal>
  </span>
</template>

<script>
export default {
  name: 'nzObservationActivityLogButton',

  props: {
    type: {
      type: String,
      required: true
    },
    url: {
      type: String,
      required: true
    }
  },

  data() {
    return {
      showModal: false,
      activities: []
    }
  },

  computed: {
    activityLogComponent() {
      const components = {
        field_observation: 'nz-field-observation-activity-log',
        timed_count: 'nz-timed-count-observation-activity-log',
        transect_count: 'nz-transect-count-observation-activity-log',
        literature_observation: 'nz-literature-observation-activity-log'
      }

      return components[this.type]
    }
  },

  methods: {
    openActivityLog() {
      axios.get(this.url).then(response => {
        this.activities = response.data.data
        this.showModal = true
      })
    }
  }
}
</script>