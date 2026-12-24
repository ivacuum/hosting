@extends('japanese.base')

@section('content_header')
@livewire(App\Domain\Wanikani\Livewire\WanikaniSearch::class)
@endsection

@push('js')
<script>
document.addEventListener('alpine:init', () => {
  Alpine.data('wanikaniList', (initialBurned = {}) => ({
    showLabels: false,
    showBurned: false,
    burned: initialBurned,
    visible: {},

    toggleReveal(id) {
      this.visible[id] = !this.visible[id]
    },

    async toggleBurn(id) {
      try {
        const isBurned = await this.$wire.burn(id)

        if (isBurned === true) {
          this.burned[id] = true
        } else if (isBurned === false) {
          delete this.burned[id]
        }
      } catch {
      }
    },

    shuffle() {
      const items = [...this.$refs.items.children]

      for (let i = items.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1))
        ;[items[i], items[j]] = [items[j], items[i]]
      }

      this.$refs.items.append(...items)
    },
  }))
})
</script>
@endpush
