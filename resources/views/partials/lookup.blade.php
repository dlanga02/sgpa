{{-- Selector com pesquisa. Parâmetros: $name, $url, $selected (array|null), $placeholder, $invalid --}}
<div x-data="lookupBox(@js($selected ?? null), @js($url), @js($name))" @click.outside="open = false" class="position-relative">
    <input type="hidden" name="{{ $name }}" :value="chosen ? chosen.id : ''">

    <div x-show="chosen" x-cloak class="d-flex align-items-center justify-content-between gap-3 border rounded bg-white px-3 py-2">
        <div>
            <div class="fw-semibold" x-text="chosen ? chosen.title : ''"></div>
            <div class="text-muted small" x-text="chosen ? chosen.subtitle : ''"></div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary" @click="clear()">Mudar</button>
    </div>

    <div x-show="!chosen">
        <input type="search" x-model="q" @input.debounce.250ms="search()" @focus="open = results.length > 0"
               class="form-control {{ ($invalid ?? false) ? 'is-invalid' : '' }}"
               placeholder="{{ $placeholder ?? 'Pesquisar...' }}" autocomplete="off">
        <div class="list-group position-absolute w-100 shadow-sm mt-1" style="z-index: 1050;" x-show="open" x-cloak>
            <template x-for="r in results" :key="r.id">
                <button type="button" class="list-group-item list-group-item-action" @click="pick(r)">
                    <div class="fw-semibold" x-text="r.title"></div>
                    <div class="small text-muted" x-text="r.subtitle"></div>
                </button>
            </template>
            <div class="list-group-item text-muted small" x-show="results.length === 0 && !loading">Nenhum resultado.</div>
        </div>
    </div>
</div>

<script>
    function lookupBox(initial, url, name) {
        return {
            chosen: initial, q: '', results: [], open: false, loading: false,
            async search() {
                if (this.q.trim().length < 2) { this.results = []; this.open = false; return; }
                this.loading = true;
                try {
                    const res = await fetch(url + '?q=' + encodeURIComponent(this.q.trim()), { headers: { 'Accept': 'application/json' } });
                    this.results = res.ok ? await res.json() : [];
                } catch (e) { this.results = []; }
                this.loading = false;
                this.open = true;
            },
            pick(r) {
                this.chosen = r; this.open = false; this.q = ''; this.results = [];
                window.dispatchEvent(new CustomEvent('lookup-picked', { detail: { name: name, item: r } }));
            },
            clear() {
                this.chosen = null;
                window.dispatchEvent(new CustomEvent('lookup-cleared', { detail: { name: name } }));
            }
        };
    }
</script>
