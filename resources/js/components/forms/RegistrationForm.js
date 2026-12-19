export default {
  name: 'nzRegistrationForm',

  // The form markup lives in the register blade and is passed to this
  // component as its default slot, because the inline-template attribute
  // was removed in Vue 3. The slot receives the component instance, so the
  // blade markup can bind to the component's data and methods (e.g.
  // `form.password`, `form.checkPassword`) the same way it did with
  // inline-template.
  render() {
    return this.$slots.default ? this.$slots.default(this) : null
  },

  props: {
    initPasswordError: String,
  },

  data() {
    return {
      password: '',
      passwordWasOnceInvalid: !!this.initPasswordError,
      passwordIsInvalid: !!this.initPasswordError,
      passwordError: this.initPasswordError,
    }
  },

  computed: {
    shouldBeDisabled() {
      return this.passwordIsInvalid
    }
  },

  methods: {
    validatePassword() {
      return this.password.length < 8
    },

    checkPassword() {
      this.passwordIsInvalid = this.validatePassword()

      if (this.passwordIsInvalid) {
        this.passwordWasOnceInvalid = true
      }

      this.passwordError = this.passwordIsInvalid
        ? this.trans('validation.min.string', {
          attribute: this.trans('labels.register.password'),
          min: 8
        })
        : ''
    },

    checkIfFixedPassword() {
      if (this.passwordWasOnceInvalid) {
        this.checkPassword()
      }
    }
  }
}
