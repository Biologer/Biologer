export default {
  name: 'nzNavbar',

  // The markup lives in the layout blade as an x-template script, because
  // the inline-template attribute was removed in Vue 3.
  template: '#navbar-template',

  data() {
    return {
      active: false,
      activeDropdown: null
    }
  },

  methods: {
    toggle() {
      this.active = !this.active;
    },

    toggleDropdown(menu) {
      this.activeDropdown = this.activeDropdown === menu ? null : menu;
    }
  }
}
