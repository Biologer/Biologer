import './bootstrap'
import { createApp } from 'vue'
import Buefy from 'buefy'
import dayjs from './dayjs'
import VueLazyload from 'vue3-lazyload'
import _eachRight from 'lodash/eachRight'
import _replace from 'lodash/replace'

const app = createApp()

app.use(VueLazyload, {
  attempt: 1,
  loading: 'data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiBlbmNvZGluZz0iVVRGLTgiPz4KPHN2ZyB3aWR0aD0iNTAiIGhlaWdodD0iNTAiIHZpZXdCb3g9IjAgMCAzOCAzOCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIiBzdHJva2U9IiMzNjM2MzYiPgogICAgPGcgZmlsbD0ibm9uZSIgZmlsbC1ydWxlPSJldmVub2RkIj4KICAgICAgICA8ZyB0cmFuc2Zvcm09InRyYW5zbGF0ZSgxIDEpIiBzdHJva2Utd2lkdGg9IjIiPgogICAgICAgICAgICA8Y2lyY2xlIHN0cm9rZS1vcGFjaXR5PSIuNSIgY3g9IjE4IiBjeT0iMTgiIHI9IjE4Ii8+CiAgICAgICAgICAgIDxwYXRoIGQ9Ik0zNiAxOGMwLTkuOTQtOC4wNi0xOC0xOC0xOCI+CiAgICAgICAgICAgICAgICA8YW5pbWF0ZVRyYW5zZm9ybQogICAgICAgICAgICAgICAgICAgIGF0dHJpYnV0ZU5hbWU9InRyYW5zZm9ybSIKICAgICAgICAgICAgICAgICAgICB0eXBlPSJyb3RhdGUiCiAgICAgICAgICAgICAgICAgICAgZnJvbT0iMCAxOCAxOCIKICAgICAgICAgICAgICAgICAgICB0bz0iMzYwIDE4IDE4IgogICAgICAgICAgICAgICAgICAgIGR1cj0iMXMiCiAgICAgICAgICAgICAgICAgICAgcmVwZWF0Q291bnQ9ImluZGVmaW5pdGUiLz4KICAgICAgICAgICAgPC9wYXRoPgogICAgICAgIDwvZz4KICAgIDwvZz4KPC9zdmc+'
})

app.use(Buefy, { defaultIconPack: 'fa' })

if (window.route) {
    app.config.globalProperties.$ziggy = window.route
}

app.config.globalProperties.trans = window.trans = (string, args = {}, defaultString = '') => {
    let value = window.App.i18n[string] || defaultString || string

    _eachRight(args, (paramVal, paramKey) => {
        value = _replace(value, `:${paramKey}`, paramVal)
    })

    return value
}

app.config.globalProperties.formatDateTime = function (value, format = 'DD.MM.YYYY HH:mm') {
  if (!value) return ''

  value = value.toString()

  return dayjs(value).format(format)
}

app.component('NzNavbar', () => import(/* webpackChunkName: "public" */ './components/Navbar'))
app.component('NzDashboardNavbar', () => import(/* webpackChunkName: "dashboard" */ './components/DashboardNavbar'))
app.component('NzAnnouncement', () => import(/* webpackChunkName: "dashboard" */ './components/Announcement'))
app.component('NzSlider', () => import(/* webpackChunkName: "public" */ './components/Slider'))
app.component('NzGroupTaxaSearchButton', () => import(/* webpackChunkName: "public" */ './components/GroupTaxaSearchButton'))

app.component('NzTokenPreference', () => import('./components/preferences/TokenPreference.vue'))
app.component('NzTokenActive', () => import('./components/preferences/token/NzTokenActive.vue'))
app.component('NzTokenNone', () => import('./components/preferences/token/NzTokenNone.vue'))
app.component('NzTokenRevoked', () => import('./components/preferences/token/NzTokenRevoked.vue'))
app.component('NzTokenExpired', () => import('./components/preferences/token/NzTokenExpired.vue'))

app.component('NzTaxaTable', () => import('./components/tables/TaxaTable'))
app.component('NzUsersTable', () => import('./components/tables/UsersTable'))
app.component('NzAnnouncementsTable', () => import('./components/tables/AnnouncementsTable'))
app.component('NzViewGroupsTable', () => import('./components/tables/ViewGroupsTable'))
app.component('NzFieldObservationsTable', () => import('./components/tables/FieldObservationsTable'))
app.component('NzLiteratureObservationsTable', () => import('./components/tables/LiteratureObservationsTable'))
app.component('NzPublicationsTable', () => import('./components/tables/PublicationsTable'))
app.component('NzTaxonomyTable', () => import('./components/tables/TaxonomyTable'))
app.component('NzTimedCountObservationsTable', () => import('./components/tables/TimedCountObservationsTable'))
app.component('NzTimedCountFieldObservationsTable', () => import('./components/tables/TimedCountFieldObservationsTable'))

app.component('NzRegistrationForm', () => import('./components/forms/RegistrationForm'))
app.component('NzUserForm', () => import('./components/forms/UserForm'))
app.component('NzTaxonForm', () => import('./components/forms/TaxonForm'))
app.component('NzFieldObservationForm', () => import('./components/forms/FieldObservationForm'))
app.component('NzLiteratureObservationForm', () => import('./components/forms/LiteratureObservationForm'))
app.component('NzViewGroupForm', () => import('./components/forms/ViewGroupForm'))
app.component('NzAnnouncementForm', () => import('./components/forms/AnnouncementForm'))
app.component('NzPublicationForm', () => import('./components/forms/PublicationForm'))

app.component('NzFieldObservationActivityLog', () => import('./components/activity/FieldObservationActivityLog'))
app.component('NzLiteratureObservationActivityLog', () => import('./components/activity/LiteratureObservationActivityLog'))
app.component('NzTaxonActivityLog', () => import('./components/activity/TaxonActivityLog'))
app.component('NzTimedCountObservationActivityLog', () => import('./components/activity/TimedCountObservationActivityLog'))

app.component('NzFieldObservationsImport', () => import('./components/imports/FieldObservationsImport'))
app.component('NzLiteratureObservationsImport', () => import('./components/imports/LiteratureObservationsImport'))

app.component('NzFieldObservationApproval', () => import('./components/FieldObservationApproval'))

app.component('NzOccurrenceChart', () => import(/* webpackChunkName: "public" */ './components/OccurrenceChart'))

app.component('NzCaptcha', () => import(/* webpackChunkName: "public" */ './components/Captcha'))

app.component('NzDeleteAccountButton', () => import(/* webpackChunkName: "dashboard" */ './components/DeleteAccountButton'))

app.component('NzCitation', () => import('./components/about/Citation'))

app.mount('#app')