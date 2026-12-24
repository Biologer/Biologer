<template>
  <button type="button" @click="openModal" class="button is-danger">
    {{ trans('labels.preferences.account.delete_account') }}
  </button>
</template>

<script>
import DeleteAccountModal from './DeleteAccountModal'

export default {
  name: 'nzDeleteAccountButton',

  props: {
    action: String,
    csrfToken: String
  },

  methods: {
    openModal() {
      const modal = this.$buefy.modal.open({
        component: DeleteAccountModal,
        hasModalCard: true,
        props: {
          action: this.action,
          csrfToken: this.csrfToken
        },
        events: {
          // In Buefy 1 (Vue 3) events must be passed explicitly,
          // otherwise they are not forwarded from the modal's component.
          close: () => modal.close()
        }
      })
    }
  }
}
</script>
