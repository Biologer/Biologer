import './bootstrap'
import { createApp, defineAsyncComponent } from 'vue'
import Buefy from 'buefy'
import dayjs from './dayjs'
import VueLazyload from 'vue3-lazyload'
import _eachRight from 'lodash/eachRight'
import _replace from 'lodash/replace'

const app = createApp()

// The Trix WYSIWYG editor elements are not Vue components.
app.config.compilerOptions.isCustomElement = (tag) => tag.startsWith('trix-')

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

app.component('NzNavbar', defineAsyncComponent(() => import(/* webpackChunkName: "public" */ './components/Navbar')))
app.component('NzDashboardNavbar', defineAsyncComponent(() => import(/* webpackChunkName: "dashboard" */ './components/DashboardNavbar')))
// Registered globally because it is used inside the dashboard navbar blade
// markup, which is passed to NzDashboardNavbar as a slot and therefore
// resolved against the root application scope.
app.component('NzSidebar', defineAsyncComponent(() => import(/* webpackChunkName: "dashboard" */ './components/Sidebar')))
app.component('NzAnnouncement', defineAsyncComponent(() => import(/* webpackChunkName: "dashboard" */ './components/Announcement')))
app.component('NzSlider', defineAsyncComponent(() => import(/* webpackChunkName: "public" */ './components/Slider')))
app.component('NzGroupTaxaSearchButton', defineAsyncComponent(() => import(/* webpackChunkName: "public" */ './components/GroupTaxaSearchButton')))

app.component('NzTokenPreference', defineAsyncComponent(() => import('./components/preferences/TokenPreference.vue')))
app.component('NzTokenActive', defineAsyncComponent(() => import('./components/preferences/token/NzTokenActive.vue')))
app.component('NzTokenNone', defineAsyncComponent(() => import('./components/preferences/token/NzTokenNone.vue')))
app.component('NzTokenRevoked', defineAsyncComponent(() => import('./components/preferences/token/NzTokenRevoked.vue')))
app.component('NzTokenExpired', defineAsyncComponent(() => import('./components/preferences/token/NzTokenExpired.vue')))

app.component('NzTaxaTable', defineAsyncComponent(() => import('./components/tables/TaxaTable')))
app.component('NzUsersTable', defineAsyncComponent(() => import('./components/tables/UsersTable')))
app.component('NzAnnouncementsTable', defineAsyncComponent(() => import('./components/tables/AnnouncementsTable')))
app.component('NzViewGroupsTable', defineAsyncComponent(() => import('./components/tables/ViewGroupsTable')))
app.component('NzFieldObservationsTable', defineAsyncComponent(() => import('./components/tables/FieldObservationsTable')))
app.component('NzLiteratureObservationsTable', defineAsyncComponent(() => import('./components/tables/LiteratureObservationsTable')))
app.component('NzPublicationsTable', defineAsyncComponent(() => import('./components/tables/PublicationsTable')))
app.component('NzTaxonomyTable', defineAsyncComponent(() => import('./components/tables/TaxonomyTable')))
app.component('NzTimedCountObservationsTable', defineAsyncComponent(() => import('./components/tables/TimedCountObservationsTable')))
app.component('NzTimedCountFieldObservationsTable', defineAsyncComponent(() => import('./components/tables/TimedCountFieldObservationsTable')))
app.component('NzDeletedObservationsTable', defineAsyncComponent(() => import('./components/tables/DeletedObservationsTable')))
app.component('NzDeletedObservationsList', defineAsyncComponent(() => import('./components/DeletedObservationsList')))

app.component('NzRegistrationForm', defineAsyncComponent(() => import('./components/forms/RegistrationForm')))
app.component('NzUserForm', defineAsyncComponent(() => import('./components/forms/UserForm')))
app.component('NzTaxonForm', defineAsyncComponent(() => import('./components/forms/TaxonForm')))
app.component('NzFieldObservationForm', defineAsyncComponent(() => import('./components/forms/FieldObservationForm')))
app.component('NzLiteratureObservationForm', defineAsyncComponent(() => import('./components/forms/LiteratureObservationForm')))
app.component('NzViewGroupForm', defineAsyncComponent(() => import('./components/forms/ViewGroupForm')))
app.component('NzAnnouncementForm', defineAsyncComponent(() => import('./components/forms/AnnouncementForm')))
app.component('NzPublicationForm', defineAsyncComponent(() => import('./components/forms/PublicationForm')))

app.component('NzFieldObservationActivityLog', defineAsyncComponent(() => import('./components/activity/FieldObservationActivityLog')))
app.component('NzLiteratureObservationActivityLog', defineAsyncComponent(() => import('./components/activity/LiteratureObservationActivityLog')))
app.component('NzTaxonActivityLog', defineAsyncComponent(() => import('./components/activity/TaxonActivityLog')))
app.component('NzTimedCountObservationActivityLog', defineAsyncComponent(() => import('./components/activity/TimedCountObservationActivityLog')))
app.component('NzTransectCountObservationActivityLog', defineAsyncComponent(() => import('./components/activity/TransectCountObservationActivityLog')))

app.component('NzObservationActivityLogButton', defineAsyncComponent(() => import('./components/ObservationActivityLogButton')))

app.component('NzFieldObservationsImport', defineAsyncComponent(() => import('./components/imports/FieldObservationsImport')))
app.component('NzLiteratureObservationsImport', defineAsyncComponent(() => import('./components/imports/LiteratureObservationsImport')))

app.component('NzFieldObservationApproval', defineAsyncComponent(() => import('./components/FieldObservationApproval')))

app.component('NzOccurrenceChart', defineAsyncComponent(() => import(/* webpackChunkName: "public" */ './components/OccurrenceChart')))

app.component('NzCaptcha', defineAsyncComponent(() => import(/* webpackChunkName: "public" */ './components/Captcha')))

app.component('NzDeleteAccountButton', defineAsyncComponent(() => import(/* webpackChunkName: "dashboard" */ './components/DeleteAccountButton')))

app.component('NzCitation', defineAsyncComponent(() => import('./components/about/Citation')))

app.mount('#app')