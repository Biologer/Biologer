<template>
  <div class="activity-log-item">
    {{ formatDateTime(activity.created_at) }} {{ activity.causer.full_name }} {{ trans('activityLog.added_record') }} {{ activity.subject_id }}
  </div>
</template>

<script>
export default {
  name: 'nzActivityLiteratureObservationCreated',

  props: {
    activity: {
      type: Object,
      required: true
    }
  }
}
</script>
