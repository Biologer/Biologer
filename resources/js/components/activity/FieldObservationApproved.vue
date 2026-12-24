<template>
  <div class="activity-log-item">
    {{ formatDateTime(activity.created_at) }} {{ activity.causer.full_name }} {{ trans('activityLog.approved') }}
  </div>
</template>

<script>
export default {
  name: 'nzActivityFieldObservationApproved',

  props: {
    activity: {
      type: Object,
      required: true
    }
  }
}
</script>
