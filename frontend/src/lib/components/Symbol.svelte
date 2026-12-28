<script lang="ts" module>
  /** Line drawings for controls, 16 × 16. The control itself carries the label. */
  const paths = {
    cards: 'M2.5 2.5h4v4h-4zM9.5 2.5h4v4h-4zM2.5 9.5h4v4h-4zM9.5 9.5h4v4h-4z',
    table: 'M2 3h12v10H2zM2 6.5h12M2 9.75h12M6 6.5V13',
    list: 'M5.5 3.5h8.5M5.5 8h8.5M5.5 12.5h8.5M2 3.5h.5M2 8h.5M2 12.5h.5',
    calendar: 'M2 3.5h12v10H2zM2 6.75h12M5 1.75v3M11 1.75v3M5 9.5h.5M7.75 9.5h.5M10.5 9.5h.5',
    filter: 'M2 3h12l-4.75 5.5v4.75l-2.5-1.5V8.5z',
    add: 'M8 2.5v11M2.5 8h11',
    auto: 'M2 3h12v8H2zM8 11v2.5M5 13.5h6',
    light: 'M8 5a3 3 0 1 0 0 6a3 3 0 1 0 0-6M8 1v1.5M8 13.5V15M1 8h1.5M13.5 8H15M3.05 3.05l1.05 1.05M11.9 11.9l1.05 1.05M3.05 12.95l1.05-1.05M11.9 4.1l1.05-1.05',
    dark: 'M13.5 9.6A6 6 0 1 1 6.4 2.5a4.8 4.8 0 0 0 7.1 7.1z',
    ascending: 'M4 13.5v-11M1.5 5L4 2.5L6.5 5M9 3.5h1.5M9 8h3.5M9 12.5h5.5',
    descending: 'M4 2.5v11M1.5 11L4 13.5L6.5 11M9 3.5h5.5M9 8h3.5M9 12.5h1.5',
  };
</script>
<script lang="ts">
  let {name}: {name: keyof typeof paths} = $props();
</script>
<svg class="symbol" viewBox="0 0 16 16" aria-hidden="true"><path d={paths[name]} /></svg>
