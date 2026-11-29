<?php
if (!defined('ROCKYBOTICE_INDEX') && !defined('ROCKYBOTICE_EPISODE')) {
    http_response_code(404);
    exit;
}
?>
<div id="donateModal" 
     x-show="donateOpen" 
     x-cloak
     data-modal-dialog
     role="dialog"
     aria-modal="true"
     aria-labelledby="donateModalTitle"
     tabindex="-1"
     @keydown.escape.window="donateOpen = false"
     class="fixed inset-0 bg-black/90 backdrop-blur-md flex items-center justify-center z-50 p-4 transition-opacity duration-300"
     style="display: flex;"> <div class="trailer-shell bg-zinc-900 w-full max-w-lg rounded-[2rem] shadow-2xl overflow-hidden relative border-2 border-zinc-700"
         x-show="donateOpen"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-300"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         @click.away="donateOpen = false">
        
        <div class="bg-zinc-800 px-6 py-2 file-tab inline-block mt-6 ml-6">
            <span class="text-[10px] uppercase tracking-widest text-zinc-400 font-sans">Kaffeekasse // Beweismittel</span>
        </div>

        <button class="absolute top-6 right-8 text-zinc-500 hover:text-white transition-colors text-3xl"
                @click="donateOpen = false" aria-label="Kaffeekasse schließen" data-modal-initial-focus>&times;</button>

        <div class="p-8 md:p-10">
            <h2 id="donateModalTitle" class="text-2xl font-bold text-white mb-4 uppercase italic tracking-tighter">
                <span class="text-[var(--ddf-red)]">!</span> Unterstützung erbeten
            </h2>
            <p class="text-zinc-400 mb-8 leading-relaxed text-sm border-l-2 border-zinc-700 pl-4 italic">
                "Justus sagt, wir brauchen mehr Kaffee für die Nachtschicht." - Hilf mit, die Serverkosten für den Bot zu decken.
            </p>
            
            <div class="grid grid-cols-1 gap-4 font-sans">
                <a href="https://www.paypal.com/donate/?hosted_button_id=PWY939TPCQ3RA" target="_blank" 
                   class="flex items-center justify-between p-4 bg-zinc-800 border border-zinc-700 rounded-xl hover:border-[var(--ddf-blue)] transition-all group">
                    <span class="font-bold text-zinc-200">PayPal</span>
                    <span class="text-[var(--ddf-blue)] group-hover:translate-x-1 transition-transform">→</span>
                </a>
                <a href="https://ko-fi.com/U6U31EV2VS" target="_blank" 
                   class="flex items-center justify-between p-4 bg-zinc-800 border border-zinc-700 rounded-xl hover:border-[var(--ddf-red)] transition-all group">
                    <span class="font-bold text-zinc-200">Ko-fi</span>
                    <span class="text-[var(--ddf-red)] group-hover:translate-x-1 transition-transform">→</span>
                </a>
                <a href="https://www.buymeacoffee.com/RonDev" target="_blank" 
                   class="flex items-center justify-between p-4 bg-zinc-800 border border-zinc-700 rounded-xl hover:border-yellow-500 transition-all group">
                    <span class="font-bold text-zinc-200">Buy Me A Coffee</span>
                    <span class="text-yellow-500 group-hover:translate-x-1 transition-transform">→</span>
                </a>
                <!--<a href="https://github.com/sponsors/RonDevHub" target="_blank" 
                   class="flex items-center justify-between p-4 bg-white/5 border border-zinc-700 rounded-xl hover:bg-white/10 transition-all group">
                    <span class="font-bold text-white">GitHub Sponsors</span>
                    <span class="text-white group-hover:translate-x-1 transition-transform">→</span>
                </a>-->
            </div>
        </div>
    </div>
</div>

<div id="infoModal" 
     x-data="{ open: false }" 
     x-show="open"
     x-cloak
     data-modal-dialog
     role="dialog"
     aria-modal="true"
     aria-labelledby="infoModalTitle"
     tabindex="-1"
     @open-info-modal.window="open = true" 
     @keydown.escape.window="open = false"
     class="fixed inset-0 bg-black/90 backdrop-blur-md flex items-center justify-center z-50 p-4 transition-all duration-300"
     style="z-index: 9999;">

    <div class="trailer-shell bg-zinc-900 w-full max-w-lg rounded-[2rem] shadow-2xl relative border-2 border-zinc-700 p-0 duration-300"
         x-show="open"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-300"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         @click.away="open = false">

        <button class="absolute top-6 right-8 text-zinc-500 hover:text-white text-3xl"
                @click="open = false" aria-label="Datenblatt schließen" data-modal-initial-focus>&times;</button>
        
        <div class="p-8 md:p-10">
            <div class="bg-zinc-800 px-6 py-2 file-tab inline-block mb-6">
                <span class="text-[10px] uppercase tracking-widest text-zinc-400 font-sans">Archiv // Information</span>
            </div>
            <h2 id="infoModalTitle" class="text-2xl font-bold text-white mb-6 uppercase italic tracking-tighter">Datenblatt</h2>
            <div class="space-y-4 text-zinc-400 text-sm leading-relaxed border-l-2 border-white pl-4">
                <p>Metadaten-Quelle: <a href="https://dreimetadaten.de" class="text-[var(--ddf-blue)] hover:underline" target="_blank">dreimetadaten.de</a></p>
                <p class="bg-red-950/30 border border-red-900/50 p-3 italic text-[11px] text-red-200 uppercase tracking-tighter">
                    Hinweis: Inoffizielles Fan-Projekt. Keine Verbindung zu Kosmos oder Europa.
                </p>
                <p>Alle Markenrechte liegen bei den jeweiligen Inhabern.</p>
                <div class="pt-4 flex justify-center opacity-70 grayscale hover:grayscale-0 transition-all">
                    <a href="https://commitcloud.net/RonDevHub/RockyBotICE" target="_blank">
                        <img src="https://mini-badges.rondev.de/forgejo/RonDevHub/RockyBotICE/release/*/*/de" alt="Release Badge">
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="contactModal" 
     x-show="contactOpen" 
     x-cloak
     data-modal-dialog
     role="dialog"
     aria-modal="true"
     aria-labelledby="contactModalTitle"
     tabindex="-1"
     @keydown.escape.window="contactOpen = false"
     class="fixed inset-0 bg-black/90 backdrop-blur-md flex items-center justify-center z-50 p-4 transition-opacity duration-300"
     style="display: flex;"> <div class="trailer-shell bg-zinc-900 w-full max-w-lg rounded-[2rem] shadow-2xl relative border-2 border-zinc-700"
         x-show="contactOpen"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-300"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         @click.away="contactOpen = false">

        <button class="absolute top-6 right-8 text-zinc-500 hover:text-white text-3xl"
                @click="contactOpen = false" aria-label="Funkkontakt schließen" data-modal-initial-focus>&times;</button>
        
        <div class="p-8 md:p-10 text-center">
            <h2 id="contactModalTitle" class="text-2xl font-bold text-white mb-2 uppercase italic tracking-tighter text-left">Funkkontakt</h2>
            <p class="text-[11px] text-zinc-500 uppercase tracking-widest mb-8 text-left font-sans">Einsatzzentrale Rocky Beach</p>
            
            <div class="space-y-3 font-sans">
                <p class="bg-blue-950/30 border border-blue-900/50 p-3 text-[12px] text-blue-300">
                    <b>Hinweis:</b> Durch <a href="https://mail-shield.net" target="_blank" class="font-bold no-underline hover:underline">MailShield</a> gesützt vor E-Mail-Lavinen
                </p>
                <a href="https://mail-shield.net/313300b5" 
                   onclick="popup=window.open('https://mail-shield.net/313300b5','mailshieldpopup','width=580,height=635'); return false;"
                   class="block w-full py-4 bg-zinc-800 border-b-2 border-zinc-700 rounded-xl hover:bg-zinc-700 transition font-bold text-zinc-200">
                   📧 E-Mail Nachricht
                </a>
                <a href="https://matrix.to/#/@rondev:matrix.s3cr.net" target="_blank"
                   class="block w-full py-4 bg-zinc-800 border-b-2 border-zinc-700 rounded-xl hover:bg-zinc-700 transition font-bold text-emerald-500 text-sm">
                   💬 Matrix (Direkt)
                </a>
                <a href="https://matrix.to/#/#RockyBotICE:matrix.s3cr.net" target="_blank"
                   class="block w-full py-4 bg-zinc-800 border-b-2 border-zinc-700 rounded-xl hover:bg-zinc-700 transition font-bold text-emerald-500 text-sm">
                   👥 Matrix (Projekt)
                </a>
                <a href="https://github.com/RonDevHub/RockyBotICE/issues" target="_blank"
                   class="block w-full py-4 bg-zinc-950 border border-zinc-800 rounded-xl hover:border-white transition font-bold text-zinc-500 text-xs uppercase tracking-widest">
                   🛠 Fehlerbericht (GitHub)
                </a>
            </div>
        </div>
    </div>
</div>

<?php if (defined('ROCKYBOTICE_INDEX')): ?>
<div id="recommendationModal"
             x-data="{
                 history: <?= $escapeHtml($recommendationHistoryJson) ?>,
                 page: 1,
                 perPage: 10,
                 get totalPages() { return Math.max(1, Math.ceil(this.history.length / this.perPage)); },
                 get visibleItems() {
                     const start = (this.page - 1) * this.perPage;
                     return this.history.slice(start, start + this.perPage);
                 }
             }"
             x-show="archiveOpen"
             x-cloak
             data-modal-dialog
             @open-recommendation-archive.window="page = 1"
             @keydown.escape.window="archiveOpen = false"
             class="fixed inset-0 bg-black/90 backdrop-blur-md flex items-center justify-center z-50 p-4"
             role="dialog"
             aria-modal="true"
             aria-labelledby="recommendationModalTitle"
             tabindex="-1">
            <div class="trailer-shell bg-zinc-900 w-full max-w-2xl max-h-[85vh] rounded-[2rem] shadow-2xl overflow-hidden relative border-2 border-zinc-700 flex flex-col"
                 x-show="archiveOpen"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-300"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 @click.away="archiveOpen = false">
                <div class="bg-zinc-800 px-6 py-2 inline-block mt-6 ml-6 shrink-0">
                    <span class="text-[10px] uppercase tracking-widest text-zinc-400 font-sans">Archiv // Funksprüche</span>
                </div>

                <button class="absolute top-6 right-8 text-zinc-500 hover:text-white transition-colors text-3xl"
                        @click="archiveOpen = false" aria-label="Empfehlungs-Archiv schließen" data-modal-initial-focus>&times;</button>

                <div class="p-6 md:p-8 overflow-y-auto">
                    <h2 id="recommendationModalTitle" class="text-2xl font-bold text-white mb-2 uppercase italic tracking-tighter">
                        Empfehlungs-Archiv
                    </h2>
                    <p class="text-sm text-zinc-500 mb-6">
                        <?= count($recommendationHistory) ?> <?= count($recommendationHistory) === 1 ? 'Empfehlung protokolliert' : 'Empfehlungen protokolliert' ?>
                    </p>

                    <?php if ($recommendationHistory): ?>
                        <ol class="space-y-3">
                            <template x-for="recommendation in visibleItems" :key="recommendation.date_iso + '-' + recommendation.id">
                                <li class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-black/30 border border-zinc-800 rounded-xl p-4">
                                    <div>
                                        <time :datetime="recommendation.date_iso" class="block text-[10px] uppercase tracking-widest text-zinc-500" x-text="recommendation.date"></time>
                                        <template x-if="recommendation.href">
                                            <a :href="recommendation.href" class="mt-1 inline-block font-bold text-zinc-200 hover:text-[var(--ddf-blue)] transition-colors" x-text="recommendation.title"></a>
                                        </template>
                                        <template x-if="!recommendation.href">
                                            <span class="mt-1 inline-block font-bold text-zinc-400" x-text="recommendation.title"></span>
                                        </template>
                                    </div>
                                    <span x-show="recommendation.label" class="text-[10px] uppercase tracking-wider text-zinc-400 bg-zinc-800 rounded px-2 py-1 self-start sm:self-auto" x-text="recommendation.label"></span>
                                </li>
                            </template>
                        </ol>
                        <nav x-show="totalPages > 1" class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 mt-6" aria-label="Seiten im Empfehlungs-Archiv">
                            <button type="button" @click="page = Math.max(1, page - 1)" :disabled="page <= 1"
                                    class="group relative overflow-hidden rounded-lg border-b-4 border-[var(--ddf-red)] bg-zinc-800 px-3 py-3 text-xs font-bold uppercase tracking-wider text-white transition disabled:cursor-not-allowed disabled:opacity-40">
                                <span class="absolute inset-0 bg-[var(--ddf-red)] translate-y-full group-hover:translate-y-0 transition-transform duration-300"></span>
                                <span class="relative z-10">← Neuere</span>
                            </button>
                            <div class="text-center bg-zinc-800 px-3 py-2">
                                <div class="font-black tracking-widest">
                                    <span class="text-white">?</span><span class="text-[var(--ddf-red)]">?</span><span class="text-[var(--ddf-blue)]">?</span>
                                </div>
                                <span class="block text-[9px] uppercase tracking-wider text-zinc-400" x-text="'Akte ' + page + ' / ' + totalPages"></span>
                            </div>
                            <button type="button" @click="page = Math.min(totalPages, page + 1)" :disabled="page >= totalPages"
                                    class="group relative overflow-hidden rounded-lg border-b-4 border-[var(--ddf-blue)] bg-zinc-800 px-3 py-3 text-xs font-bold uppercase tracking-wider text-white transition disabled:cursor-not-allowed disabled:opacity-40">
                                <span class="absolute inset-0 bg-[var(--ddf-blue)] translate-y-full group-hover:translate-y-0 transition-transform duration-300"></span>
                                <span class="relative z-10">Ältere →</span>
                            </button>
                        </nav>
                    <?php else: ?>
                        <p class="rounded-xl border border-zinc-800 bg-black/30 p-5 text-sm text-zinc-400">
                            Es sind noch keine Empfehlungen protokolliert.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
    </div>
<?php endif; ?>

<script>
  (() => {
    let activeDialog = null;
    let returnFocus = null;
    let lastModalTrigger = null;
    const dialogSelector = '[data-modal-dialog]';
    const focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

    const getFocusableElements = (dialog) => Array.from(dialog.querySelectorAll(focusableSelector))
      .filter((element) => element.getClientRects().length > 0 && !element.hasAttribute('hidden'));

    const syncActiveDialog = () => {
      let visibleDialog = null;
      document.querySelectorAll(dialogSelector).forEach((dialog) => {
        if (!dialog.hasAttribute('x-cloak') && window.getComputedStyle(dialog).display !== 'none') {
          visibleDialog = dialog;
        }
      });

      if (visibleDialog === activeDialog) return;

      if (visibleDialog) {
        if (!activeDialog) {
          returnFocus = lastModalTrigger && lastModalTrigger.isConnected
            ? lastModalTrigger
            : document.activeElement;
        }
        lastModalTrigger = null;
        activeDialog = visibleDialog;
        const initialFocus = activeDialog.querySelector('[data-modal-initial-focus]') || getFocusableElements(activeDialog)[0] || activeDialog;
        initialFocus.focus();
        return;
      }

      if (activeDialog) {
        activeDialog = null;
        if (returnFocus && returnFocus.isConnected && typeof returnFocus.focus === 'function') {
          returnFocus.focus();
        }
        returnFocus = null;
      }
    };

    document.addEventListener('click', (event) => {
      const trigger = event.target instanceof Element
        ? event.target.closest('[data-modal-trigger]')
        : null;
      if (trigger) lastModalTrigger = trigger;
    });

    document.addEventListener('keydown', (event) => {
      if (!activeDialog || event.key !== 'Tab') return;

      const focusableElements = getFocusableElements(activeDialog);
      if (focusableElements.length === 0) {
        event.preventDefault();
        activeDialog.focus();
        return;
      }

      const first = focusableElements[0];
      const last = focusableElements[focusableElements.length - 1];
      if (event.shiftKey && (document.activeElement === first || !activeDialog.contains(document.activeElement))) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && (document.activeElement === last || !activeDialog.contains(document.activeElement))) {
        event.preventDefault();
        first.focus();
      }
    });

    new MutationObserver(syncActiveDialog).observe(document.body, {
      subtree: true,
      attributes: true,
      attributeFilter: ['class', 'style', 'x-cloak'],
    });
    syncActiveDialog();
  })();
</script>