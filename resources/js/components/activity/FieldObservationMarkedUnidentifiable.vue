<template>
  <div class="activity-log-item">
    {{ formatDateTime(activity.created_at) }} {{ activity.causer.full_name }} {{ trans('activityLog.marked_unidentifiable') }}: {{ activity.properties.reason }}
  </div>
</template>

<script>
export default {
  name: 'nzActivityFieldObservationMarkedUnidentifiable',

  props: {
    activity: {
      type: Object,
      required: true
    }
  }
}
</script>
