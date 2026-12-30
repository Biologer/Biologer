<template>
  <div class="activity-log-item">
    {{ formatDateTime(activity.created_at) }} {{ activity.causer.full_name }} {{ trans('activityLog.restored') }}
  </div>
</template>

<script>
export default {
  name: 'nzActivityTransectCountObservationRestored',

  props: {
    activity: {
      type: Object,
      required: true
    }
  }
}
</script>