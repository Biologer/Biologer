<b-dropdown position="is-top-right" class="is-right" v-cloak>
    <template v-slot:trigger>
<button class="button">
        <span>{{ LaravelLocalization::getCurrentLocaleNative() }}</span>
        <b-icon icon="angle-up"></b-icon>
    </button>
</template>

    @foreach(LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
        <a href="{{ LaravelLocalization::getLocalizedURL($localeCode, null, [], true) }}"
            rel="alternate"
            hreflang="{{ $localeCode }}"
            class="dropdown-item"
        >{{ trans('languages.'.$properties['name']) }} ({{ $properties['native'] }})</a>
    @endforeach
</b-dropdown>
