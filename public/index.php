<?php

use DreiBot\Utils;
use DreiBot\Logger;

define('ROCKYBOTICE_INDEX', true);

require_once __DIR__ . '/../src/Utils.php';
require_once __DIR__ . '/../src/Logger.php';

$config = require __DIR__ . '/../config/config.php';
Logger::init($config);

$escapeHtml = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$catalogueSources = [
    ['file' => 'Serie.json', 'key' => 'serie', 'type' => 'serie', 'label' => 'Serie'],
    ['file' => 'Spezial.json', 'key' => 'spezial', 'type' => 'spezial', 'label' => 'Spezial'],
    ['file' => 'Kurzgeschichten.json', 'key' => 'kurzgeschichten', 'type' => 'kurzgeschichten', 'label' => 'Kurzgeschichte'],
];
$catalogue = [];

foreach ($catalogueSources as $source) {
    $data = Utils::loadJson($config['data_path'] . $source['file']);

    foreach ($data[$source['key']] ?? [] as $episode) {
        if (!is_array($episode)) {
            continue;
        }

        $id = $episode['ids']['dreimetadaten'] ?? null;
        if (!is_scalar($id) || !ctype_digit((string) $id)) {
            continue;
        }

        $catalogue[] = [
            'episode' => $episode,
            'id' => (string) $id,
            'type' => $source['type'],
            'label' => $source['label'],
        ];
    }
}

$episodesById = [];
foreach ($catalogue as $record) {
    $episodesById[$record['id']] = $record;
}

$searchInput = $_GET['q'] ?? '';
$searchQuery = is_string($searchInput) ? trim($searchInput) : '';
$showNightArchiveNote = strcasecmp($searchQuery, 'nachtakte') === 0;
$typeInput = $_GET['type'] ?? 'all';
$allowedTypes = ['all', 'serie', 'spezial', 'kurzgeschichten'];
$typeFilter = is_string($typeInput) && in_array($typeInput, $allowedTypes, true)
    ? $typeInput
    : 'all';

$containsQuery = static function (string $haystack, string $needle): bool {
    if ($needle === '') {
        return true;
    }

    if (function_exists('mb_stripos')) {
        return mb_stripos($haystack, $needle, 0, 'UTF-8') !== false;
    }

    return stripos($haystack, $needle) !== false;
};

$filteredCatalogue = array_values(array_filter($catalogue, static function (array $record) use ($typeFilter, $searchQuery, $containsQuery): bool {
    if ($typeFilter !== 'all' && $record['type'] !== $typeFilter) {
        return false;
    }

    $episode = $record['episode'];
    $searchFields = [
        $episode['titel'] ?? '',
        $episode['nummer'] ?? '',
        $episode['autor'] ?? '',
        $episode['hörspielskriptautor'] ?? '',
        $episode['beschreibung'] ?? '',
        $episode['gesamtbeschreibung'] ?? '',
        $episode['sprechrollen'] ?? '',
        $episode['veröffentlichungsdatum'] ?? '',
        $record['label'],
    ];
    $searchParts = [];

    foreach ($searchFields as $value) {
        if (is_scalar($value)) {
            $searchParts[] = (string) $value;
        } else {
            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $searchParts[] = is_string($encoded) ? $encoded : '';
        }
    }

    return $containsQuery(implode(' ', $searchParts), $searchQuery);
}));

$randomUnavailable = false;
if (($_GET['action'] ?? '') === 'random') {
    if ($catalogue) {
        $randomRecord = $catalogue[random_int(0, count($catalogue) - 1)];
        header('Location: /folge' . $randomRecord['id'], true, 302);
        exit;
    }

    $randomUnavailable = true;
}

$pageInput = $_GET['page'] ?? 1;
$requestedPage = is_scalar($pageInput)
    ? filter_var((string) $pageInput, FILTER_VALIDATE_INT)
    : false;
$currentPage = $requestedPage === false || $requestedPage < 1 ? 1 : $requestedPage;
$itemsPerPage = 6;
$totalResults = count($filteredCatalogue);
$totalPages = max(1, (int) ceil($totalResults / $itemsPerPage));
$currentPage = min($currentPage, $totalPages);
$visibleResults = array_slice($filteredCatalogue, ($currentPage - 1) * $itemsPerPage, $itemsPerPage);

$pageParameters = [];
if ($searchQuery !== '') {
    $pageParameters['q'] = $searchQuery;
}
if ($typeFilter !== 'all') {
    $pageParameters['type'] = $typeFilter;
}
$pageUrl = static function (int $page) use ($pageParameters): string {
    return '/?' . http_build_query($pageParameters + ['page' => $page]);
};

$displayValue = static function ($value): string {
    if (is_array($value)) {
        $values = array_filter($value, 'is_scalar');
        return implode(', ', array_map(static function ($item): string {
            return (string) $item;
        }, $values));
    }

    return is_scalar($value) ? (string) $value : '';
};

$logPath = __DIR__ . '/../data/log.json';
$recommendationHistory = [];
$currentCaseId = null;

if (file_exists($logPath)) {
    $logData = json_decode(file_get_contents($logPath), true);
    if (is_array($logData) && !empty($logData)) {
        krsort($logData);

        foreach ($logData as $date => $loggedCaseId) {
            if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                continue;
            }

            $dateObject = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
                continue;
            }

            if (!is_scalar($loggedCaseId) || !ctype_digit((string) $loggedCaseId)) {
                continue;
            }

            $id = (string) $loggedCaseId;
            $record = $episodesById[$id] ?? null;
            $recommendationHistory[] = [
                'date' => $dateObject->format('d.m.Y'),
                'date_iso' => $dateObject->format('Y-m-d'),
                'id' => $id,
                'title' => $record
                    ? $displayValue($record['episode']['titel'] ?? 'Unbekannter Fall')
                    : 'Fallakte nicht im aktuellen Archiv',
                'label' => $record['label'] ?? '',
                'href' => $record ? '/folge' . $id : null,
            ];
        }
    }
}

$currentCaseId = $recommendationHistory[0]['id'] ?? null;
$recommendationHistoryJson = json_encode(
    $recommendationHistory,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);
$href = $currentCaseId ? "/folge" . $currentCaseId : "#";

if (($_GET['archive_fragment'] ?? '') === '1') {
    require __DIR__ . '/../templates/archive-results.php';
    exit;
}
?>
<!DOCTYPE html>
<html lang="de" class="scroll-smooth">

<head>
  <meta charset="UTF-8">
  <title><?php echo htmlspecialchars($config['botname']); ?> - Zentrale Rocky Beach</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
  <link rel="icon" type="image/png" href="/public/favicon.png"><meta name="description" content="Die drei ??? übernehmen jeden Fall – und RockyBotICE übernimmt die tägliche Empfehlung.">
  <meta name="keywords" content="drei ???, mastodon, mastodon bot, bot, die drei fragezeichen">
  <link rel="canonical" href="https://rockybotice.rondev.de/">
  <link rel="icon" type="image/png" href="/public/img/logo.png">
  <link rel="stylesheet" href="/public/assets/style-v.2.1.css">
  <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body x-data="{ infoOpen: false, donateOpen: false, contactOpen: false, archiveOpen: false, cardOpen: false }" class="min-h-screen flex items-center justify-center p-4 md:p-10">

  <?php require_once __DIR__ . '/../public/_modals.php'; ?>

  <main class="max-w-5xl w-full trailer-shell rounded-[2rem] overflow-hidden relative">

    <div class="absolute top-4 left-4 w-2 h-2 rounded-full bg-zinc-700 shadow-inner"></div>
    <div class="absolute top-4 right-4 w-2 h-2 rounded-full bg-zinc-700 shadow-inner"></div>
    <div class="absolute bottom-4 left-4 w-2 h-2 rounded-full bg-zinc-700 shadow-inner"></div>
    <div class="absolute bottom-4 right-4 w-2 h-2 rounded-full bg-zinc-700 shadow-inner"></div>

    <header class="pt-12 px-8 md:px-16 pb-8 border-b border-zinc-800">
      <div class="inline-block bg-zinc-800 px-8 py-2 file-tab mb-4">
        <span class="text-[10px] uppercase tracking-[0.3em] text-zinc-400 font-sans">Streng Geheim // Fallakte: <?php echo date('Y'); ?></span>
      </div>

      <h1 class="text-4xl md:text-7xl font-black italic uppercase tracking-tighter">
        <span class="text-white">Die drei</span>
        <span class="text-white">?</span><span class="text-[var(--ddf-red)]">?</span><span class="text-[var(--ddf-blue)]">?</span>
      </h1>
      <p class="mt-4 text-zinc-500 max-w-xl text-lg italic">
        "Die drei ??? übernehmen jeden Fall - und <?php echo htmlspecialchars($config['botname']); ?> übernimmt die tägliche Empfehlung." – Zentrale Rocky Beach, Telefon 017...
      </p>
    </header>

    <div class="flex flex-col md:flex-row">
      <div class="flex-1 p-8 md:p-16 space-y-10 border-r border-zinc-800">

        <section class="relative">
          <div class="absolute -left-4 -top-4 opacity-10 pointer-events-none">
            <svg width="100" height="100" viewBox="0 0 512 512" fill="white">
              <path d="M256 0c-141.4 0-256 114.6-256 256s114.6 256 256 256 256-114.6 256-256-114.6-256-256-256zm0 464c-114.7 0-208-93.3-208-208s93.3-208 208-208 208 93.3 208 208-93.3 208-208 208z" />
            </svg>
          </div>
          <h2 class="text-xl font-bold border-b border-zinc-700 pb-2 mb-4 text-zinc-300">🔍 Sachverhalt</h2>
          <p class="text-zinc-400 leading-relaxed">
            Der Bot <?php echo htmlspecialchars($config['botname']); ?> ermittelt täglich <?php echo htmlspecialchars($config['cron_time']); ?> Uhr in der Hörspiel-Datenbank.
            Ergebnisse werden unmittelbar via Mastodon-Funkspruch an die Öffentlichkeit weitergegeben.
          </p>
        </section>

        <section>
          <h2 class="text-xl font-bold border-b border-zinc-700 pb-2 mb-4 text-zinc-300">📋 Protokoll</h2>
          <ul class="space-y-3 text-sm text-zinc-400">
            <li class="flex items-start gap-3"><span class="text-white">■</span> <?php echo htmlspecialchars($config['log_days']); ?> Tage Sperrfrist für Wiederholungen.</li>
            <li class="flex items-start gap-3"><span class="text-[var(--ddf-red)]">■</span> Vollständige Metadaten-Analyse (<a href="https://dreimetadaten.de" target="_blank" class="text-zinc-300 hover:text-[var(--ddf-blue)] underline decoration-zinc-700 hover:decoration-[var(--ddf-blue)] transition-all duration-300">dreimetadaten.de</a>).</li>
            <li class="flex items-start gap-3"><span class="text-[var(--ddf-blue)]">■</span> Inklusive vollständige Fallakte (Cover-Art).</li>
          </ul>
        </section>

        <section id="archiv" class="space-y-5">
          <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
              <div class="inline-block bg-zinc-800 px-6 py-1 file-tab mb-4">
                <span class="text-[10px] uppercase tracking-widest text-zinc-400 font-sans">Archiv</span>
              </div>
              <h2 class="text-xl font-bold border-b border-zinc-700 pb-2 text-zinc-300">Fallarchiv</h2>
              <p class="mt-2 text-sm text-zinc-500"><?= count($catalogue) ?> Akten im Archiv</p>
            </div>
            <form method="get" action="/" class="flex flex-wrap gap-2">
              <label class="sr-only" for="case-search">Fall, Autor oder Sprecher suchen</label>
              <input id="case-search" type="search" name="q" value="<?= $escapeHtml($searchQuery) ?>"
                placeholder="Fall, Autor, Sprecher ..."
                class="min-w-0 flex-1 bg-zinc-900 border border-zinc-700 rounded-lg px-3 py-2 text-sm text-white placeholder:text-zinc-500 focus:border-[var(--ddf-blue)]">
              <label class="sr-only" for="case-type">Falltyp</label>
              <select id="case-type" name="type"
                class="bg-zinc-900 border border-zinc-700 rounded-lg px-3 py-2 text-sm text-zinc-300 focus:border-[var(--ddf-blue)]">
                <option value="all" <?= $typeFilter === 'all' ? 'selected' : '' ?>>Alle Typen</option>
                <option value="serie" <?= $typeFilter === 'serie' ? 'selected' : '' ?>>Serie</option>
                <option value="spezial" <?= $typeFilter === 'spezial' ? 'selected' : '' ?>>Spezial</option>
                <option value="kurzgeschichten" <?= $typeFilter === 'kurzgeschichten' ? 'selected' : '' ?>>Kurzgeschichten</option>
              </select>
              <button type="submit" class="bg-zinc-700 hover:bg-zinc-600 rounded-lg px-4 py-2 text-sm font-bold text-white transition-colors">
                Suchen
              </button>
            </form>
          </div>

          <form method="get" action="/">
            <button type="submit" name="action" value="random"
              class="w-full sm:w-auto bg-[var(--ddf-blue)]/15 border border-[var(--ddf-blue)]/50 hover:bg-[var(--ddf-blue)]/25 rounded-lg px-4 py-2 text-sm font-bold text-white transition-colors">
              🎲 Zufallsfall öffnen
            </button>
          </form>

          <?php if ($randomUnavailable): ?>
            <p class="text-sm text-amber-300" role="status">Im Archiv wurde kein gültiger Fall für die Zufallsauswahl gefunden.</p>
          <?php endif; ?>

          <?php require __DIR__ . '/../templates/archive-results.php'; ?>
        </section>

        <section class="mt-8">
          <div class="inline-block bg-zinc-800 px-6 py-1 file-tab mb-4">
            <span class="text-[10px] uppercase tracking-widest text-zinc-400 font-sans">System // Repository</span>
          </div>

          <h2 class="text-xl font-bold border-b border-zinc-700 pb-2 mb-4 text-zinc-300">
            🗂️ Quellcode-Archiv
          </h2>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <a href="https://github.com/RonDevHub/RockyBotICE" target="_blank"
              class="flex items-center justify-between p-3 bg-zinc-900/50 border border-zinc-800 rounded-lg hover:border-white transition-all group">
              <div class="flex items-center gap-3">
                <span class="text-xl grayscale group-hover:grayscale-0 transition">🐙</span>
                <span class="text-xs font-bold uppercase tracking-wider">GitHub</span>
              </div>
              <span class="text-[10px] text-zinc-500 font-mono group-hover:text-white">src/main</span>
            </a>

            <a href="https://codeberg.org/RonDevHub/RockyBotICE" target="_blank"
              class="flex items-center justify-between p-3 bg-zinc-900/50 border border-zinc-800 rounded-lg hover:border-blue-400 transition-all group">
              <div class="flex items-center gap-3">
                <span class="text-xl grayscale group-hover:grayscale-0 transition">🏔️</span>
                <span class="text-xs font-bold uppercase tracking-wider">Codeberg</span>
              </div>
              <span class="text-[10px] text-zinc-500 font-mono group-hover:text-blue-400">mirror/git</span>
            </a>
          </div>

          <p class="mt-4 text-[10px] text-zinc-400 italic font-mono leading-tight">
            Hinweis: Der Code ist Open-Source unter der CC-BY-4.0 license archiviert. Zugriff für befugte Ermittler gestattet.
          </p>
        </section>

      </div>

      <aside class="w-full md:w-72 bg-black/30 p-8 flex flex-col justify-between">
        <div class="space-y-6">
          <div class="flex items-center justify-between gap-3">
            <h3 class="text-xs font-sans font-bold uppercase tracking-widest text-zinc-400">Schaltkonsole</h3>
            <button id="console-easteregg-trigger" type="button"
              aria-label="Geheime Funknotiz öffnen: dreimal aktivieren"
              class="rounded border border-zinc-700 bg-zinc-900/70 px-2 py-1 text-[9px] font-bold uppercase tracking-[0.2em] text-zinc-500 transition-colors hover:border-[var(--ddf-blue)] hover:text-white">
              <span aria-hidden="true">SIGNAL</span>
            </button>
          </div>

          <div class="space-y-4">

            <a href="https://mastodon.social/@RockyBotICE"
              target="_blank"
              rel="noopener noreferrer"
              class="block w-full group relative overflow-hidden bg-zinc-800 p-4 rounded-lg border-b-4 border-white active:border-b-0 active:translate-y-1 transition-all text-center">

              <div class="absolute inset-0 bg-gray-50/20 translate-y-full group-hover:translate-y-0 transition-transform duration-300 z-10"></div>

              <span class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-40 transition-all duration-300 pointer-events-none transform group-hover:scale-110 -rotate-12 z-20">
                <span class="border-4 border-white px-2 py-1 text-2xl font-black uppercase text-white tracking-tighter leading-none">Streng Geheim</span>
              </span>

              <span class="relative z-30 text-xs font-bold uppercase text-white">Funksprüche/Mastodon</span>
            </a>

            <button data-modal-trigger aria-haspopup="dialog" aria-controls="donateModal" @click="donateOpen = true" class="w-full group relative overflow-hidden bg-zinc-800 p-4 rounded-lg border-b-4 border-red-700 active:border-b-0 active:translate-y-1 transition-all">

              <div class="absolute inset-0 bg-red-600 translate-y-full group-hover:translate-y-0 transition-transform duration-300 z-10"></div>

              <span class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-40 transition-all duration-500 pointer-events-none transform group-hover:scale-125 rotate-12 z-20">
                <span class="border-4 border-white/60 px-2 py-1 text-2xl font-black uppercase text-white tracking-tighter leading-none">Top Secret</span>
              </span>

              <span class="relative z-30 text-xs font-bold uppercase text-white">Kaffeekasse</span>
            </button>

            <button data-modal-trigger aria-haspopup="dialog" aria-controls="contactModal" @click="contactOpen = true" class="w-full group relative overflow-hidden bg-zinc-800 p-4 rounded-lg border-b-4 border-blue-700 active:border-b-0 active:translate-y-1 transition-all">

              <div class="absolute inset-0 bg-blue-600 translate-y-full group-hover:translate-y-0 transition-transform duration-300 z-10"></div>

              <span class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-40 transition-all duration-300 pointer-events-none transform group-hover:rotate-[-15deg] group-hover:scale-110 z-20">
                <span class="border-4 border-white/60 px-2 py-1 text-2xl font-black uppercase text-white tracking-tighter leading-none">Eilt Sehr!</span>
              </span>

              <span class="relative z-30 text-xs font-bold uppercase text-white">Funkkontakt</span>
            </button>

            <a href="<?= htmlspecialchars($href) ?>"
               target="_blank"
               rel="noopener noreferrer"
               class="block w-full group relative overflow-hidden bg-zinc-800 p-4 rounded-lg border-b-4 border-purple-700 active:border-b-0 active:translate-y-1 transition-all text-center">

              <div class="absolute inset-0 bg-purple-600 translate-y-full group-hover:translate-y-0 transition-transform duration-300 z-10"></div>

            <span class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-40 transition-all duration-300 pointer-events-none transform group-hover:scale-110 -rotate-12 z-20">
              <span class="border-4 border-white/60 px-2 py-1 text-2xl font-black uppercase text-white tracking-tighter leading-none">Fast gelöst</span>
            </span>

            <span class="relative z-30 text-xs font-bold uppercase text-white tracking-widest">Aktueller Fall 
              <?php if($currentCaseId): ?>
                <span class="opacity-50 ml-1">#<?= $currentCaseId ?></span>
              <?php endif; ?>
            </span>
            </a>

            <button data-modal-trigger aria-haspopup="dialog" aria-controls="recommendationModal" @click="archiveOpen = true; $dispatch('open-recommendation-archive')" class="w-full group relative overflow-hidden bg-zinc-800 p-4 rounded-lg border-b-4 border-purple-700 active:border-b-0 active:translate-y-1 transition-all">
              <div class="absolute inset-0 bg-purple-600 translate-y-full group-hover:translate-y-0 transition-transform duration-300 z-10"></div>
              <span class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-40 transition-all duration-300 pointer-events-none transform group-hover:scale-110 -rotate-12 z-20">
                <span class="border-4 border-white/60 px-2 py-1 text-2xl font-black uppercase text-white tracking-tighter leading-none">Akten geprüft</span>
              </span>
              <span class="relative z-30 text-xs font-bold uppercase text-white tracking-widest">Empfehlungs-Archiv</span>
            </button>

            <button data-modal-trigger aria-haspopup="dialog" aria-controls="investigatorCardModal" @click="cardOpen = true"
              class="w-full group relative overflow-hidden bg-zinc-800 p-4 rounded-lg border-b-4 border-amber-700 active:border-b-0 active:translate-y-1 transition-all">
              <div class="absolute inset-0 bg-amber-600 translate-y-full group-hover:translate-y-0 transition-transform duration-300 z-10"></div>
              <span class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-40 transition-all duration-300 pointer-events-none transform group-hover:scale-125 -rotate-12 z-20">
                <span class="border-4 border-white/60 px-2 py-1 text-2xl font-black uppercase text-white tracking-tighter leading-none">Ermitteln</span>
              </span>
              <span class="relative z-30 text-xs font-bold uppercase text-white tracking-widest">Ermittlerausweis</span>
            </button>

            <button data-modal-trigger aria-haspopup="dialog" aria-controls="infoModal" @click="$dispatch('open-info-modal')" class="group relative overflow-hidden w-full bg-zinc-900 p-4 rounded-lg border border-zinc-700 hover:bg-zinc-800 transition-colors text-xs uppercase font-bold text-zinc-500">

              <span class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-20 transition-all duration-300 pointer-events-none transform rotate-6 z-20">
                <span class="border-2 border-zinc-500 px-2 py-1 text-xl font-black uppercase text-zinc-500">Archiviert</span>
              </span>

              <span class="relative z-30 text-xs font-bold uppercase text-white tracking-widest">Archiv-Infos</span>
            </button>

          </div>
        </div>

        <div class="mt-12 pt-6 border-t border-zinc-800 text-[10px] text-zinc-400 uppercase leading-loose">
          Standort: Rocky Beach<br>
          1. Detektiv: Justus Jonas<br>
          2. Detektiv: Peter Shaw<br>
          Recherchen & Archiv: Bob Andrews
        </div>
      </aside>
    </div>

    <footer class="bg-black/40 p-4 flex flex-col items-center gap-4">
      <div class="flex items-center justify-center gap-2">
        <span class="text-[10px] text-zinc-400 uppercase tracking-[0.1em]">
            Made with ❤️ and ☕️ - powered by 
            <a href="https://rondev.de" target="_blank" class="animate-ddf font-black">RonDev</a>
        </span>
      </div>

      <div class="w-full flex items-center justify-center gap-4">
        <div class="h-[1px] flex-1 bg-zinc-800"></div>
        <span class="text-[10px] text-zinc-400 uppercase tracking-[0.5em] whitespace-nowrap">Ende der Akte</span>
        <div class="h-[1px] flex-1 bg-zinc-800"></div>
      </div>
    </footer>
  </main>

  <div id="investigatorCardModal"
    x-show="cardOpen"
    x-cloak
    data-modal-dialog
    role="dialog"
    aria-modal="true"
    aria-labelledby="investigatorCardTitle"
    tabindex="-1"
    @keydown.escape.window="cardOpen = false"
    @click.self="cardOpen = false"
    class="fixed inset-0 z-[60] flex items-center justify-center bg-black/90 p-4 backdrop-blur-md">
    <div x-show="cardOpen"
      x-transition:enter="transition ease-out duration-200"
      x-transition:enter-start="opacity-0 scale-95"
      x-transition:enter-end="opacity-100 scale-100"
      x-transition:leave="transition ease-in duration-150"
      x-transition:leave-start="opacity-100 scale-100"
      x-transition:leave-end="opacity-0 scale-95"
      class="trailer-shell relative max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-zinc-700">
      <button type="button"
        @click="cardOpen = false"
        aria-label="Ermittlerausweis schließen"
        data-modal-initial-focus
        class="absolute right-5 top-4 z-10 text-3xl text-zinc-400 hover:text-white">&times;</button>

      <div class="p-6 md:p-8">
        <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.25em] text-[var(--ddf-blue)]">Akte 04 // Sonderdienst</p>
        <h2 id="investigatorCardTitle" class="mb-2 pr-10 text-2xl font-black uppercase tracking-tight text-white">Ermittlerausweis</h2>
        <p class="mb-6 text-sm text-zinc-400">Erstelle lokal eine eigene Karte und lade sie als PNG herunter.</p>

        <form id="investigator-card-form" class="space-y-4">
          <div>
            <label for="investigator-card-name" class="mb-1 block text-xs font-bold uppercase tracking-wider text-zinc-300">Name</label>
            <input id="investigator-card-name" name="name" type="text" maxlength="28" autocomplete="name" required
              class="w-full rounded-lg border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-white focus:border-[var(--ddf-blue)]"
              placeholder="Dein Name">
          </div>
          <div>
            <label for="investigator-card-specialty" class="mb-1 block text-xs font-bold uppercase tracking-wider text-zinc-300">Zuständig für</label>
            <select id="investigator-card-specialty" name="specialty" required
              class="w-full rounded-lg border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-white focus:border-[var(--ddf-blue)]">
              <option value="" selected disabled>Ermittlungsgebiet auswählen</option>
              <option value="Verschollene Gegenstände">Verschollene Gegenstände</option>
              <option value="Rätselhafte Geräusche">Rätselhafte Geräusche</option>
              <option value="Digitale Spuren">Digitale Spuren</option>
              <option value="Ungeklärte Snack-Vorfälle">Ungeklärte Snack-Vorfälle</option>
              <option value="Verirrte Hinweise">Verirrte Hinweise</option>
            </select>
          </div>
          <button type="submit"
            class="w-full rounded-lg border-b-4 border-[var(--ddf-blue)] bg-zinc-800 px-4 py-3 text-xs font-bold uppercase tracking-widest text-white transition-colors hover:bg-zinc-700 active:translate-y-1 active:border-b-0">
            Ausweis erstellen
          </button>
        </form>

        <p id="investigator-card-status" class="mt-4 min-h-5 text-sm text-zinc-300" role="status" aria-live="polite"></p>
        <div id="investigator-card-preview" class="hidden space-y-3">
          <img id="investigator-card-image" class="w-full rounded-lg border border-zinc-700" alt="Vorschau des erstellten Ermittlerausweises">
          <button id="investigator-card-download" type="button" disabled
            class="w-full rounded-lg border border-zinc-700 bg-zinc-800 px-4 py-3 text-xs font-bold uppercase tracking-widest text-white hover:border-[var(--ddf-blue)] disabled:cursor-not-allowed disabled:opacity-50">
            PNG herunterladen
          </button>
        </div>
        <canvas id="investigator-card-canvas" width="1200" height="760" class="hidden" aria-hidden="true"></canvas>
      </div>
    </div>
  </div>

  <div id="console-easteregg-toast" role="status" aria-live="polite" aria-atomic="true"
    class="fixed bottom-4 left-4 right-4 z-40 hidden rounded-lg border border-zinc-700 border-l-4 border-l-[var(--ddf-blue)] bg-zinc-950 p-4 shadow-2xl sm:left-auto sm:w-80">
    <p class="text-[9px] font-bold uppercase tracking-[0.25em] text-[var(--ddf-blue)]">Funknotiz // verschlüsselt</p>
    <p class="mt-2 text-sm text-zinc-200">Eine Spur ist nur der Anfang.</p>
  </div>

  <script>
    (() => {
      const consoleTrigger = document.getElementById('console-easteregg-trigger');
      const consoleToast = document.getElementById('console-easteregg-toast');

      if (consoleTrigger && consoleToast) {
        let activationCount = 0;
        let resetTimer;
        let dismissTimer;

        consoleTrigger.addEventListener('click', () => {
          activationCount += 1;
          window.clearTimeout(resetTimer);

          if (activationCount < 3) {
            resetTimer = window.setTimeout(() => {
              activationCount = 0;
            }, 3000);
            return;
          }

          activationCount = 0;
          consoleToast.classList.remove('hidden');
          window.clearTimeout(dismissTimer);
          dismissTimer = window.setTimeout(() => {
            consoleToast.classList.add('hidden');
          }, 6000);
        });
      }

      const cardForm = document.getElementById('investigator-card-form');
      const cardNameInput = document.getElementById('investigator-card-name');
      const cardSpecialty = document.getElementById('investigator-card-specialty');
      const cardCanvas = document.getElementById('investigator-card-canvas');
      const cardPreview = document.getElementById('investigator-card-preview');
      const cardImage = document.getElementById('investigator-card-image');
      const cardDownload = document.getElementById('investigator-card-download');
      const cardStatus = document.getElementById('investigator-card-status');

      if (cardForm && cardNameInput && cardSpecialty && cardCanvas && cardPreview && cardImage && cardDownload && cardStatus) {
        let generatedCard = null;
        let generation = 0;
        const invalidatePreview = () => {
          generation += 1;
          generatedCard = null;
          cardPreview.classList.add('hidden');
          cardDownload.disabled = true;
          cardStatus.textContent = '';
        };

        cardNameInput.addEventListener('input', invalidatePreview);
        cardSpecialty.addEventListener('change', invalidatePreview);

        cardForm.addEventListener('submit', (event) => {
          event.preventDefault();
          const name = cardNameInput.value.trim();
          cardNameInput.setCustomValidity(name ? '' : 'Bitte gib einen Namen ein.');
          if (!cardForm.reportValidity()) return;
          const currentGeneration = ++generation;
          generatedCard = null;
          cardPreview.classList.add('hidden');
          cardDownload.disabled = true;
          cardStatus.textContent = 'Der Ausweis wird erstellt.';

          const context = cardCanvas.getContext('2d');
          if (!context) {
            cardStatus.textContent = 'Der Ausweis kann in diesem Browser nicht erstellt werden.';
            return;
          }

          context.fillStyle = '#080b10';
          context.fillRect(0, 0, cardCanvas.width, cardCanvas.height);
          context.strokeStyle = '#596575';
          context.lineWidth = 4;
          context.strokeRect(24, 24, cardCanvas.width - 48, cardCanvas.height - 48);
          context.strokeStyle = '#273242';
          context.lineWidth = 2;
          context.strokeRect(42, 42, cardCanvas.width - 84, cardCanvas.height - 84);

          context.fillStyle = '#141c27';
          context.fillRect(44, 44, cardCanvas.width - 88, 132);
          context.fillStyle = '#e2001a';
          context.fillRect(44, 44, 12, 132);
          context.fillStyle = '#009ee0';
          context.fillRect(56, 44, 6, 132);

          context.textBaseline = 'alphabetic';
          context.fillStyle = '#f4f4f5';
          context.font = 'bold 38px "Courier New", monospace';
          context.fillText('ERMITTLERKARTE', 88, 102);
          context.fillStyle = '#a1a1aa';
          context.font = 'bold 20px "Courier New", monospace';
          context.fillText('GASTDIENST // AKTE 04', 90, 142);

          context.save();
          context.translate(1012, 118);
          context.rotate(-0.08);
          context.strokeStyle = '#e2001a';
          context.lineWidth = 5;
          context.strokeRect(-104, -34, 208, 68);
          context.fillStyle = '#e2001a';
          context.font = 'bold 26px "Courier New", monospace';
          context.textAlign = 'center';
          context.fillText('AKTE 04', 0, 9);
          context.restore();

          context.textAlign = 'left';
          context.fillStyle = '#717b89';
          context.font = 'bold 19px "Courier New", monospace';
          context.fillText('NAME DER ERMITTLUNGSPERSON', 78, 260);

          const displayName = name.toLocaleUpperCase('de-DE');
          let nameFontSize = 62;
          do {
            context.font = `bold ${nameFontSize}px "Courier New", monospace`;
            if (context.measureText(displayName).width <= 1030 || nameFontSize <= 38) break;
            nameFontSize -= 2;
          } while (nameFontSize > 38);
          context.fillStyle = '#f4f4f5';
          context.fillText(displayName, 78, 352);

          context.fillStyle = '#273242';
          context.fillRect(78, 405, 1044, 2);
          context.fillStyle = '#009ee0';
          context.font = 'bold 19px "Courier New", monospace';
          context.fillText('ZUSTÄNDIG FÜR', 78, 468);

          const specialty = cardSpecialty.value;
          let specialtyFontSize = 38;
          do {
            context.font = `bold ${specialtyFontSize}px "Courier New", monospace`;
            if (context.measureText(specialty).width <= 1030 || specialtyFontSize <= 28) break;
            specialtyFontSize -= 2;
          } while (specialtyFontSize > 28);
          context.fillStyle = '#f4f4f5';
          context.fillText(specialty, 78, 526);

          context.fillStyle = '#717b89';
          context.font = 'bold 16px "Courier New", monospace';
          context.fillText('SONDERDIENST // TEMPORÄRER AUSWEIS', 78, 658);

          if (typeof cardCanvas.toBlob !== 'function') {
            cardStatus.textContent = 'PNG-Downloads werden in diesem Browser nicht unterstützt.';
            return;
          }

          cardCanvas.toBlob((blob) => {
            if (currentGeneration !== generation) return;
            if (!blob) {
              cardStatus.textContent = 'Der PNG-Ausweis konnte nicht erstellt werden.';
              return;
            }

            generatedCard = blob;
            cardImage.src = cardCanvas.toDataURL('image/png');
            cardImage.alt = `Ermittlerkarte für ${name}, zuständig für ${cardSpecialty.value}.`;
            cardPreview.classList.remove('hidden');
            cardDownload.disabled = false;
            cardStatus.textContent = 'Ausweis erstellt. Du kannst die PNG-Datei jetzt herunterladen.';
          }, 'image/png');
        });

        cardDownload.addEventListener('click', () => {
          if (!generatedCard) {
            cardStatus.textContent = 'Erstelle zuerst einen Ausweis.';
            return;
          }

          const downloadUrl = URL.createObjectURL(generatedCard);
          const downloadLink = document.createElement('a');
          downloadLink.href = downloadUrl;
          downloadLink.download = 'ermittlerausweis-akte-04.png';
          document.body.appendChild(downloadLink);
          downloadLink.click();
          downloadLink.remove();
          window.setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
          cardStatus.textContent = 'Der PNG-Download wurde gestartet.';
        });
      } else {
        console.error('Der Ermittlerausweis-Generator ist unvollständig im Dokument.');
      }

      let archiveResults = document.getElementById('archive-results');
      if (!archiveResults || !window.fetch || !window.DOMParser || !window.history.pushState) return;

      const loadArchivePage = async (target, updateHistory) => {
        const requestUrl = new URL(target, window.location.href);
        requestUrl.searchParams.set('archive_fragment', '1');

        try {
          const response = await fetch(requestUrl.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
          });
          if (!response.ok) throw new Error('Archivseite konnte nicht geladen werden.');

          const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
          const replacement = fragment.getElementById('archive-results');
          if (!replacement) throw new Error('Archiv-Ergebnisliste fehlt in der Serverantwort.');

          archiveResults.replaceWith(replacement);
          archiveResults = replacement;
          if (updateHistory) window.history.pushState({ archive: true }, '', target);
        } catch (error) {
          console.error('Archiv-Navigation fehlgeschlagen; lade die Zielseite vollständig.', error);
          window.location.assign(target);
        }
      };

      document.addEventListener('click', (event) => {
        const link = event.target instanceof Element
          ? event.target.closest('#archive-results nav a')
          : null;
        if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        loadArchivePage(link.href, true);
      });

      window.addEventListener('popstate', () => {
        loadArchivePage(window.location.href, false);
      });
    })();
  </script>
</body>

</html>