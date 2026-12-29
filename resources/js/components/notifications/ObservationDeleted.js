export default {
  link() {
    // The record no longer exists, there is nothing to link to.
    return null
  },

  message(notification) {
    const causerName = notification.data.causer_name

    return notification.data.taxon_name
      ? trans('notifications.observations.deleted_by_other_message_with_taxon', { causerName, taxonName: notification.data.taxon_name })
      : trans('notifications.observations.deleted_by_other_message', { causerName })
  }
}