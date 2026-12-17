<div>
    <button
        type="button"
        wire:click="logout"
        wire:loading.attr="disabled"
        class="flex w-full items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50 disabled:opacity-60"
    >
        <i class="fas fa-power-off w-5"></i>
        <span class="flex-1 text-left">Sair</span>
    </button>
</div>
