<button type="button" x-data="themeSwitch" x-on:click="next()" x-bind:aria-label="label" x-bind:title="label" aria-label="Switch theme" {{ $attributes->merge(['class' => 'btn-icon']) }}>
    <span x-show="theme === 'system'"><x-icon name="monitor" /></span>
    <span x-show="theme === 'light'" x-cloak><x-icon name="sun" /></span>
    <span x-show="theme === 'dark'" x-cloak><x-icon name="moon" /></span>
</button>
