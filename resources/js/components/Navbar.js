export default {
  name: 'nzNavbar',

  // The navbar markup lives in the layout blade and is passed to this
  // component as its default slot, because the inline-template attribute
  // was removed in Vue 3. The slot receives the component instance, so the
  // blade markup can bind to the component's data and methods (e.g.
  // `navbar.active`, `navbar.toggle`) the same way it did with
  // inline-template.
  render() {
    return this.$slots.default ? this.$slots.default(this) : null
  },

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
