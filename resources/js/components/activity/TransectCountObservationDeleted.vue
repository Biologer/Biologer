<template>
  <div class="activity-log-item">
    {{ formatDateTime(activity.created_at) }} {{ activity.causer.full_name }} {{ trans('activityLog.deleted') }}
  </div>
</template>

<script>
export default {
  name: 'nzActivityTransectCountObservationDeleted',

  props: {
    activity: {
      type: Object,
      required: true
    }
  }
}
</script>