import NzSidebar from '@/components/Sidebar'

export default {
  name: 'nzDashboardNavbar',

  // The markup lives in the layout blade as an x-template script, because
  // the inline-template attribute was removed in Vue 3.
  template: '#dashboard-navbar-template',

  components: {
    NzSidebar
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
