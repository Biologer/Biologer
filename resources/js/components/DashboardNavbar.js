export default {
  name: 'nzDashboardNavbar',

  // The navbar markup lives in the layout blade and is passed to this
  // component as its default slot, because the inline-template attribute
  // was removed in Vue 3. The slot receives the component instance, so the
  // blade markup can bind to the component's data and methods (e.g.
  // `navbar.active`, `navbar.toggleSidebar`) the same way it did with
  // inline-template.
  render() {
    return this.$slots.default ? this.$slots.default(this) : null
  },

  props: {
    hasUnread: Boolean
  },

  data() {
    return {
      active: false,
      showSidebar: false,
      hasUnreadNotifications: this.hasUnread
    }
  },

  methods: {
    toggle() {
      this.active = !this.active;
    },

    toggleSidebar() {
        this.showSidebar = !this.showSidebar;
    },
  },
}
