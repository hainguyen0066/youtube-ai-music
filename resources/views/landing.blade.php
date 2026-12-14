<!DOCTYPE html>
<html lang="vi" class="dark scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Việt AI Music — Tuyển Chọn Nhạc AI Việt Nam</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background-color: #07070c;
      color: #f4f4f8;
    }
    .font-mono { font-family: 'JetBrains Mono', monospace; }
    .glass {
      background: rgba(18, 18, 28, 0.8);
      backdrop-filter: blur(18px);
      border: 1px solid rgba(255, 255, 255, 0.08);
    }
    .glow-btn {
      background: linear-gradient(135deg, #f97316 0%, #ec4899 50%, #8b5cf6 100%);
      box-shadow: 0 8px 30px rgba(236, 72, 153, 0.32);
    }
    .glow-btn:hover { filter: brightness(1.08); }
  </style>
</head>
<body class="min-h-screen pb-16 selection:bg-pink-500 selection:text-white relative overflow-x-hidden">
  <!-- Ambient Glows -->
  <div class="pointer-events-none fixed inset-0 overflow-hidden z-0">
    <div class="absolute -top-40 -left-40 w-[520px] h-[520px] rounded-full bg-orange-600/15 blur-[130px]"></div>
    <div class="absolute top-20 -right-40 w-[520px] h-[520px] rounded-full bg-fuchsia-600/15 blur-[130px]"></div>
  </div>

  <!-- Header -->
  <header class="sticky top-0 z-30 border-b border-white/10 bg-[#07070c]/85 backdrop-blur-xl">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-orange-500 via-pink-500 to-violet-600 flex items-center justify-center shadow-lg shadow-pink-500/25">
          <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3" />
          </svg>
        </div>
        <div>
          <div class="font-extrabold text-base sm:text-lg tracking-tight">
            Việt AI Music
          </div>
          <p class="text-[11px] text-zinc-400">Tuyển Chọn Nhạc AI Việt Nam Hay Nhất Từ YouTube</p>
        </div>
      </div>

      <div class="flex items-center gap-2.5">
        <button onclick="playShuffle()" class="px-4 py-2 rounded-xl text-xs font-bold glow-btn text-white transition cursor-pointer">
          🔀 Phát Ngẫu Nhiên
        </button>
      </div>
    </div>
  </header>

  <main class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 pt-6 sm:pt-8 space-y-8">
    <!-- Stage Player + Controls -->
    <section class="grid lg:grid-cols-12 gap-6 items-start">
      <!-- Left: YouTube Stage Player -->
      <div class="lg:col-span-7 glass rounded-3xl overflow-hidden shadow-2xl">
        <div class="aspect-video bg-black relative">
          <div id="yt-player-mount" class="w-full h-full"></div>
        </div>
        <div class="p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4 border-t border-white/10">
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2 mb-1">
              <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-red-500/20 text-red-300 border border-red-500/30">Đang Phát</span>
              <span id="now-genre" class="text-[11px] font-mono text-zinc-400 uppercase">--</span>
            </div>
            <h1 id="now-title" class="font-extrabold text-base sm:text-lg text-white truncate">Chọn một bài hát bên dưới</h1>
            <p id="now-artist" class="text-xs text-zinc-400 truncate">--</p>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <button onclick="prevTrack()" class="px-3 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-xs font-bold cursor-pointer">⏮ Trước</button>
            <button onclick="nextTrack()" class="px-3.5 py-2 rounded-xl bg-white text-black hover:bg-zinc-200 text-xs font-extrabold cursor-pointer">Tiếp ⏭</button>
          </div>
        </div>
      </div>

      <!-- Right: Search + Add YouTube -->
      <div class="lg:col-span-5 space-y-5">
        <!-- Search -->
        <div class="glass rounded-3xl p-5 space-y-4 relative z-20">
          <div class="flex items-center justify-between">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-zinc-200">🔍 Tìm Kiếm Bài Hát</h2>
          </div>
          <div class="relative">
            <input id="search-input" type="text" autocomplete="off"
                   placeholder="Gõ tên bài, ca sĩ (không dấu cũng ra, vd: mua, bolero, lofi)..."
                   onfocus="showLocalSuggestions()"
                   oninput="debouncedSearch()"
                   class="w-full px-4 py-2.5 rounded-xl bg-black/50 border border-white/10 text-sm text-white placeholder-zinc-500 focus:outline-none focus:border-pink-500" />
            <div id="local-suggest-box" class="hidden absolute left-0 right-0 mt-1.5 rounded-2xl bg-[#11111b] border border-white/15 shadow-2xl overflow-hidden z-30 max-h-64 overflow-y-auto"></div>
          </div>
          <div class="flex flex-wrap gap-1.5" id="genre-pills">
            <button onclick="setGenre('all')" data-genre="all" class="genre-pill px-3 py-1 rounded-full text-xs font-bold bg-white text-black cursor-pointer">Tất cả</button>
            <button onclick="setGenre('nhac-tre')" data-genre="nhac-tre" class="genre-pill px-3 py-1 rounded-full text-xs font-bold bg-white/5 text-zinc-300 border border-white/10 cursor-pointer">Nhạc Trẻ AI</button>
            <button onclick="setGenre('lofi')" data-genre="lofi" class="genre-pill px-3 py-1 rounded-full text-xs font-bold bg-white/5 text-zinc-300 border border-white/10 cursor-pointer">Lofi Chill</button>
            <button onclick="setGenre('bolero')" data-genre="bolero" class="genre-pill px-3 py-1 rounded-full text-xs font-bold bg-white/5 text-zinc-300 border border-white/10 cursor-pointer">Bolero AI</button>
            <button onclick="setGenre('rock')" data-genre="rock" class="genre-pill px-3 py-1 rounded-full text-xs font-bold bg-white/5 text-zinc-300 border border-white/10 cursor-pointer">Rock AI</button>
            <button onclick="setGenre('remix')" data-genre="remix" class="genre-pill px-3 py-1 rounded-full text-xs font-bold bg-white/5 text-zinc-300 border border-white/10 cursor-pointer">Remix</button>
            <button onclick="setGenre('kiem-hiep')" data-genre="kiem-hiep" class="genre-pill px-3 py-1 rounded-full text-xs font-bold bg-white/5 text-zinc-300 border border-white/10 cursor-pointer">⚔️ Kiếm Hiệp</button>
          </div>
        </div>

        <!-- Search / Add directly from YouTube -->
        <div class="glass rounded-3xl p-5 space-y-3">
          <div class="flex items-center justify-between">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-zinc-200">📺 Tìm &amp; Thêm Từ YouTube</h2>
            <span class="text-[11px] text-zinc-400">Nhập tên bài hoặc dán link</span>
          </div>
          <form onsubmit="handleYoutubeQuery(event)" class="space-y-2.5 relative">
            <div class="flex gap-2">
              <div class="relative flex-1 min-w-0">
                <input id="yt-input" type="text" required autocomplete="off"
                       placeholder="Gõ tên bài (vd: Kẻ say tình 2) hoặc dán link YouTube..."
                       oninput="debouncedYtSuggest()"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-black/50 border border-white/10 text-sm text-white placeholder-zinc-500 focus:outline-none focus:border-red-500" />
                <div id="yt-suggest-box" class="hidden absolute left-0 right-0 mt-1.5 rounded-2xl bg-[#11111b] border border-white/15 shadow-2xl overflow-hidden z-30 max-h-60 overflow-y-auto"></div>
              </div>
              <select id="yt-genre" class="px-3 py-2.5 rounded-xl bg-black/60 border border-white/10 text-xs text-zinc-200 focus:outline-none">
                <option value="nhac-tre">Nhạc Trẻ</option>
                <option value="lofi">Lofi Chill</option>
                <option value="bolero">Bolero</option>
                <option value="rock">Rock AI</option>
                <option value="remix">Remix</option>
                <option value="kiem-hiep">Kiếm Hiệp</option>
              </select>
            </div>
            <button id="btn-yt" type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-red-600 to-rose-600 hover:brightness-110 text-xs font-extrabold uppercase tracking-wider text-white transition cursor-pointer">
              🔍 Tìm Trên YouTube / Thêm Link
            </button>
          </form>

          <!-- Live YouTube Search Results -->
          <div id="yt-results-wrap" class="hidden space-y-2 pt-2 border-t border-white/10">
            <div class="flex items-center justify-between text-xs text-zinc-400">
              <span>Kết quả từ YouTube (<span id="yt-results-count">0</span>)</span>
              <button type="button" onclick="document.getElementById('yt-results-wrap').classList.add('hidden')" class="hover:text-white cursor-pointer">Đóng ✕</button>
            </div>
            <div id="yt-results-list" class="max-h-72 overflow-y-auto space-y-2 pr-1"></div>
          </div>
        </div>
      </div>
    </section>

    <!-- Recent History (from browser cookie) -->
    <section id="history-section" class="hidden space-y-3">
      <div class="flex items-center justify-between">
        <h2 class="text-base sm:text-lg font-extrabold tracking-tight flex items-center gap-2">
          <span>🕒 Nghe Gần Đây</span>
          <span id="history-count" class="text-xs font-normal text-zinc-400">(0)</span>
        </h2>
        <button onclick="clearHistory()" class="text-xs text-zinc-400 hover:text-red-400 transition cursor-pointer">
          Xoá lịch sử
        </button>
      </div>
      <div id="history-strip" class="flex gap-3 overflow-x-auto pb-2"></div>
    </section>

    <!-- Curated Playlist Grid -->
    <section class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="text-xl font-extrabold tracking-tight">Danh Sách Nhạc AI Việt Nam Tuyển Chọn (<span id="track-count">0</span>)</h2>
          <span class="text-xs text-zinc-400">Tự động chuyển bài khi hết video</span>
        </div>
        <div class="flex items-center gap-2">
          <label for="sort-select" class="text-xs text-zinc-400">Sắp xếp:</label>
          <select id="sort-select" onchange="runRustSearch()" class="px-3 py-1.5 rounded-xl bg-black/60 border border-white/15 text-xs font-semibold text-white focus:outline-none focus:border-pink-500 cursor-pointer">
            <option value="views_desc" selected>🔥 Lượt view YouTube cao nhất</option>
            <option value="newest">🆕 Mới thêm gần đây</option>
            <option value="plays_desc">🎧 Nghe nhiều trên web</option>
          </select>
        </div>
      </div>

      <div id="tracks-grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4"></div>

      <div id="load-more-wrap" class="hidden pt-4 text-center">
        <button id="btn-load-more" onclick="loadMoreTracks()" class="px-6 py-3 rounded-2xl glass hover:bg-white/10 border border-white/15 text-sm font-bold text-white transition cursor-pointer">
          ⬇ Xem thêm 20 bài nữa
        </button>
      </div>
    </section>
  </main>

  <!-- Toast -->
  <div id="toast" class="fixed bottom-5 right-5 z-50 hidden px-4 py-3 rounded-xl glass border border-pink-500/40 text-xs sm:text-sm font-semibold text-white shadow-2xl"></div>

  <script src="https://www.youtube.com/iframe_api"></script>
  <script>
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let allTracks = @json($tracks);
    let visibleTracks = [...allTracks];
    const PAGE_SIZE = 20;
    let visibleLimit = PAGE_SIZE;
    let currentGenre = 'all';
    let currentTrack = null;
    let ytPlayer = null;
    let ytReady = false;
    let searchTimer = null;

    const GENRE_LABELS = {
      'nhac-tre': 'Nhạc Trẻ AI',
      'lofi': 'Lofi Chill AI',
      'bolero': 'Bolero / Trữ Tình AI',
      'rock': 'Rock AI',
      'remix': 'Remix / Sôi Động',
      'kiem-hiep': 'Kiếm Hiệp AI',
    };

    function showToast(msg) {
      const t = document.getElementById('toast');
      t.textContent = msg;
      t.classList.remove('hidden');
      clearTimeout(window._tt);
      window._tt = setTimeout(() => t.classList.add('hidden'), 3200);
    }

    function escapeHtml(str) {
      return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    }

    const HISTORY_COOKIE = 'viet_ai_music_history';
    const HISTORY_MAX = 12;

    function readHistory() {
      try {
        const prefix = HISTORY_COOKIE + '=';
        const part = document.cookie.split('; ').find(r => r.startsWith(prefix));
        if (!part) return [];
        const parsed = JSON.parse(decodeURIComponent(part.slice(prefix.length)));
        return Array.isArray(parsed) ? parsed.filter(x => x && x.v) : [];
      } catch {
        return [];
      }
    }

    function writeHistory(items) {
      const expires = new Date(Date.now() + 30 * 86400 * 1000).toUTCString();
      const secure = location.protocol === 'https:' ? '; Secure' : '';
      let list = items.slice(0, HISTORY_MAX);
      let encoded = encodeURIComponent(JSON.stringify(list));
      while (encoded.length > 3600 && list.length > 1) {
        list.pop();
        encoded = encodeURIComponent(JSON.stringify(list));
      }
      document.cookie = `${HISTORY_COOKIE}=${encoded}; expires=${expires}; path=/; SameSite=Lax${secure}`;
    }

    function saveHistory(t) {
      if (!t || !t.youtube_id) return;
      const entry = {
        v: String(t.youtube_id),
        t: String(t.title || '').slice(0, 70),
        a: String(t.artist || '').slice(0, 35),
        g: String(t.genre || 'nhac-tre'),
      };
      const updated = [entry, ...readHistory().filter(x => x.v !== entry.v)].slice(0, HISTORY_MAX);
      writeHistory(updated);
      renderHistory();
    }

    function clearHistory() {
      document.cookie = `${HISTORY_COOKIE}=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/; SameSite=Lax`;
      renderHistory();
      showToast('Đã xoá lịch sử nghe nhạc.');
    }

    function playFromHistory(vid) {
      const found = allTracks.find(x => x.youtube_id === vid);
      if (found) {
        loadTrack(found, true);
        return;
      }
      const h = readHistory().find(x => x.v === vid);
      if (h) {
        loadTrack({ id: 0, youtube_id: h.v, title: h.t, artist: h.a, genre: h.g, plays: 0 }, true);
      }
    }

    function renderHistory() {
      const items = readHistory();
      const sec = document.getElementById('history-section');
      const strip = document.getElementById('history-strip');
      document.getElementById('history-count').textContent = `(${items.length})`;
      if (!items.length) {
        sec.classList.add('hidden');
        strip.innerHTML = '';
        return;
      }
      sec.classList.remove('hidden');
      strip.innerHTML = items.map(h => {
        const isPlaying = currentTrack && currentTrack.youtube_id === h.v;
        return `
          <div onclick="playFromHistory('${escapeHtml(h.v)}')"
               class="w-56 shrink-0 glass rounded-xl p-2.5 flex items-center gap-2.5 cursor-pointer transition ${isPlaying ? 'ring-2 ring-pink-500' : 'hover:border-white/25'}">
            <img src="https://i.ytimg.com/vi/${escapeHtml(h.v)}/hqdefault.jpg" alt="" class="w-14 h-10 rounded-lg object-cover shrink-0 bg-black" />
            <div class="min-w-0 flex-1">
              <div class="text-xs font-bold text-white truncate">${escapeHtml(h.t)}</div>
              <div class="text-[10px] text-zinc-400 truncate">${escapeHtml(h.a)}</div>
            </div>
          </div>
        `;
      }).join('');
    }

    window.onYouTubeIframeAPIReady = function () {
      ytReady = true;
      if (visibleTracks.length && !currentTrack) {
        loadTrack(visibleTracks[0], false);
      }
    };

    function loadTrack(t, autoplay = true) {
      if (!t || !t.youtube_id) return;
      currentTrack = t;
      document.getElementById('now-title').textContent = t.title;
      document.getElementById('now-artist').textContent = t.artist;
      document.getElementById('now-genre').textContent = GENRE_LABELS[t.genre] || t.genre;

      if (autoplay && t.id) {
        fetch(`/api/tracks/${t.id}/play`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } }).catch(() => {});
        t.plays = (t.plays || 0) + 1;
      }
      if (autoplay) {
        saveHistory(t);
      }

      if (ytPlayer && typeof ytPlayer.loadVideoById === 'function') {
        if (autoplay && t.id) {
          ytPlayer.loadVideoById(t.youtube_id);
        } else {
          ytPlayer.cueVideoById(t.youtube_id);
        }
      } else if (typeof YT !== 'undefined' && YT.Player) {
        ytPlayer = new YT.Player('yt-player-mount', {
          videoId: t.youtube_id,
          playerVars: { autoplay: autoplay ? 1 : 0, rel: 0, modestbranding: 1 },
          events: {
            onStateChange: (e) => {
              if (e.data === YT.PlayerState.ENDED) {
                nextTrack();
              }
            }
          }
        });
      } else {
        // Fallback direct iframe if YT IFrame API hasn't loaded yet
        document.getElementById('yt-player-mount').innerHTML =
          `<iframe class="w-full h-full" src="https://www.youtube.com/embed/${t.youtube_id}?autoplay=${autoplay ? 1 : 0}&rel=0" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>`;
      }

      renderTracks();
    }

    function nextTrack() {
      const list = visibleTracks.length ? visibleTracks : allTracks;
      if (!list.length) return;
      const idx = currentTrack ? list.findIndex(x => x.id === currentTrack.id) : -1;
      loadTrack(list[(idx + 1) % list.length], true);
    }

    function prevTrack() {
      const list = visibleTracks.length ? visibleTracks : allTracks;
      if (!list.length) return;
      const idx = currentTrack ? list.findIndex(x => x.id === currentTrack.id) : 0;
      loadTrack(list[(idx - 1 + list.length) % list.length], true);
    }

    function playShuffle() {
      const list = visibleTracks.length ? visibleTracks : allTracks;
      if (!list.length) return;
      const pick = list[Math.floor(Math.random() * list.length)];
      loadTrack(pick, true);
      showToast('🔀 Đang phát ngẫu nhiên: ' + pick.title);
    }

    function setGenre(g) {
      currentGenre = g;
      document.querySelectorAll('.genre-pill').forEach(b => {
        const active = b.dataset.genre === g;
        b.className = active
          ? 'genre-pill px-3 py-1 rounded-full text-xs font-bold bg-white text-black cursor-pointer'
          : 'genre-pill px-3 py-1 rounded-full text-xs font-bold bg-white/5 text-zinc-300 border border-white/10 cursor-pointer';
      });
      runRustSearch();
    }

    const QUICK_TAGS = ['Kẻ say tình 2', 'Thiệp hồng sai tên', 'Họa phận ái lưu', 'Kiếm hiệp', 'Bolero AI', 'Lofi chill'];
    let ytSuggestTimer = null;

    function showLocalSuggestions() {
      const q = document.getElementById('search-input').value.trim();
      const box = document.getElementById('local-suggest-box');
      if (!q) {
        box.innerHTML = `
          <div class="p-2.5 border-b border-white/10 text-[11px] text-zinc-400">Gợi ý tìm nhanh:</div>
          <div class="p-2 flex flex-wrap gap-1.5">
            ${QUICK_TAGS.map(tag => `<button type="button" onmousedown="pickLocalTag('${escapeHtml(tag)}')" class="px-2.5 py-1 rounded-full bg-white/5 hover:bg-pink-500/25 border border-white/10 text-xs text-zinc-200 cursor-pointer">${escapeHtml(tag)}</button>`).join('')}
          </div>
        `;
        box.classList.remove('hidden');
        return;
      }

      const matches = visibleTracks.slice(0, 6);
      if (!matches.length) {
        box.classList.add('hidden');
        return;
      }
      box.innerHTML = matches.map(t => `
        <button type="button" onmousedown="pickLocalTrack(${t.id})" class="w-full px-3 py-2 flex items-center gap-2.5 hover:bg-white/10 text-left transition cursor-pointer border-b border-white/5 last:border-0">
          <img src="${escapeHtml(t.cover_url)}" alt="" class="w-10 h-7 rounded object-cover shrink-0 bg-black" />
          <div class="min-w-0 flex-1">
            <div class="text-xs font-semibold text-white truncate">${escapeHtml(t.title)}</div>
            <div class="text-[10px] text-zinc-400 truncate">${escapeHtml(t.artist)} ${t.youtube_views ? '• 👁 ' + fmtViews(t.youtube_views) : ''}</div>
          </div>
        </button>
      `).join('');
      box.classList.remove('hidden');
    }

    function pickLocalTag(tag) {
      document.getElementById('search-input').value = tag;
      document.getElementById('local-suggest-box').classList.add('hidden');
      runRustSearch();
    }

    function pickLocalTrack(id) {
      const t = allTracks.find(x => x.id === id);
      document.getElementById('local-suggest-box').classList.add('hidden');
      if (t) loadTrack(t, true);
    }

    function debouncedYtSuggest() {
      clearTimeout(ytSuggestTimer);
      const val = document.getElementById('yt-input').value.trim();
      const box = document.getElementById('yt-suggest-box');
      if (!val || /^(https?:\/\/)?(www\.)?(youtube\.com|youtu\.be)\//i.test(val)) {
        box.classList.add('hidden');
        return;
      }
      ytSuggestTimer = setTimeout(async () => {
        try {
          const res = await fetch(`/api/youtube-suggest?q=${encodeURIComponent(val)}`);
          const data = await res.json();
          const list = data.suggestions || [];
          if (!list.length) {
            box.classList.add('hidden');
            return;
          }
          box.innerHTML = list.map(s => `
            <button type="button" onmousedown="pickYtSuggestion('${escapeHtml(s)}')" class="w-full px-3.5 py-2 text-left text-xs text-zinc-200 hover:bg-white/10 flex items-center gap-2 cursor-pointer border-b border-white/5 last:border-0">
              <span class="text-zinc-500">🔍</span>
              <span class="truncate">${escapeHtml(s)}</span>
            </button>
          `).join('');
          box.classList.remove('hidden');
        } catch {
          box.classList.add('hidden');
        }
      }, 180);
    }

    function pickYtSuggestion(text) {
      document.getElementById('yt-input').value = text;
      document.getElementById('yt-suggest-box').classList.add('hidden');
      handleYoutubeQuery(new Event('submit'));
    }

    document.addEventListener('click', (e) => {
      if (!e.target.closest('#search-input') && !e.target.closest('#local-suggest-box')) {
        document.getElementById('local-suggest-box')?.classList.add('hidden');
      }
      if (!e.target.closest('#yt-input') && !e.target.closest('#yt-suggest-box')) {
        document.getElementById('yt-suggest-box')?.classList.add('hidden');
      }
    });

    function debouncedSearch() {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(async () => {
        await runRustSearch();
        if (document.activeElement === document.getElementById('search-input')) {
          showLocalSuggestions();
        }
      }, 150);
    }

    function loadMoreTracks() {
      visibleLimit += PAGE_SIZE;
      renderTracks();
    }

    async function runRustSearch() {
      const q = document.getElementById('search-input').value;
      const sort = document.getElementById('sort-select')?.value || 'views_desc';
      visibleLimit = PAGE_SIZE;
      try {
        const res = await fetch(`/api/search?q=${encodeURIComponent(q)}&genre=${encodeURIComponent(currentGenre)}&sort=${encodeURIComponent(sort)}`);
        const data = await res.json();
        if (data.ok) {
          visibleTracks = data.tracks;
          renderTracks();
        }
      } catch {
        // Fallback client filter
        visibleTracks = allTracks.filter(t => currentGenre === 'all' || t.genre === currentGenre);
        renderTracks();
      }
    }

    async function handleYoutubeQuery(e) {
      e.preventDefault();
      const input = document.getElementById('yt-input').value.trim();
      if (!input) return;

      const isUrl = /^(https?:\/\/)?(www\.)?(youtube\.com|youtu\.be)\//i.test(input);
      if (isUrl) {
        await importYoutubeUrl(input, document.getElementById('yt-genre').value, true);
        document.getElementById('yt-input').value = '';
        return;
      }

      const btn = document.getElementById('btn-yt');
      btn.disabled = true;
      btn.textContent = '⏳ Đang tìm trên YouTube...';
      try {
        const res = await fetch(`/api/youtube-search?q=${encodeURIComponent(input)}`);
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.message || 'Tìm kiếm YouTube thất bại');
        renderYoutubeResults(data.results || []);
      } catch (err) {
        showToast('❌ ' + err.message);
      } finally {
        btn.disabled = false;
        btn.textContent = '🔍 Tìm Trên YouTube / Thêm Link';
      }
    }

    let lastYtResults = [];
    function renderYoutubeResults(items) {
      lastYtResults = items;
      const wrap = document.getElementById('yt-results-wrap');
      const list = document.getElementById('yt-results-list');
      document.getElementById('yt-results-count').textContent = items.length;
      wrap.classList.remove('hidden');

      if (!items.length) {
        list.innerHTML = `<div class="text-xs text-zinc-500 py-4 text-center">Không tìm thấy video nào trên YouTube.</div>`;
        return;
      }

      list.innerHTML = items.map((item, idx) => `
        <div class="flex items-center gap-2.5 p-2 rounded-xl bg-black/45 border border-white/10 hover:border-white/25 transition">
          <img src="${escapeHtml(item.cover_url)}" alt="" class="w-16 h-10 rounded-lg object-cover shrink-0" />
          <div class="min-w-0 flex-1">
            <div class="text-xs font-bold text-white truncate">${escapeHtml(item.title)}</div>
            <div class="text-[10px] text-zinc-400 truncate">${escapeHtml(item.artist)} ${item.duration ? '• ' + escapeHtml(item.duration) : ''} ${item.views ? '• ' + escapeHtml(item.views) : ''}</div>
          </div>
          <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" onclick="playYtSearchResult(${idx}, false)" class="px-2.5 py-1.5 rounded-lg bg-white text-black text-[11px] font-bold hover:bg-zinc-200 cursor-pointer" title="Phát ngay">▶</button>
            <button type="button" onclick="playYtSearchResult(${idx}, true)" class="px-2.5 py-1.5 rounded-lg bg-red-600/80 hover:bg-red-600 text-white text-[11px] font-bold cursor-pointer" title="Lưu vào danh sách">+ Lưu</button>
          </div>
        </div>
      `).join('');
    }

    async function playYtSearchResult(idx, saveToDb) {
      const item = lastYtResults[idx];
      if (!item) return;
      if (saveToDb) {
        await importYoutubeUrl(`https://www.youtube.com/watch?v=${item.youtube_id}`, document.getElementById('yt-genre').value, true);
      } else {
        loadTrack({
          id: 0,
          title: item.title,
          artist: item.artist,
          genre: document.getElementById('yt-genre').value,
          youtube_id: item.youtube_id,
          plays: 0,
        }, true);
        showToast('▶ Đang phát từ YouTube: ' + item.title);
      }
    }

    async function importYoutubeUrl(url, genre, playAfter = true) {
      const btn = document.getElementById('btn-yt');
      btn.disabled = true;
      btn.textContent = '⏳ Đang lưu từ YouTube...';
      try {
        const res = await fetch('/api/youtube', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
          body: JSON.stringify({ url, genre })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.message || 'Không thể thêm bài từ YouTube');
        if (!data.existed) {
          allTracks.unshift(data.track);
          visibleTracks.unshift(data.track);
        }
        renderTracks();
        if (playAfter) loadTrack(data.track, true);
        showToast(data.existed ? '▶ Bài này đã có sẵn trong list!' : `📺 Đã lưu "${data.track.title}" vào danh sách!`);
      } catch (err) {
        showToast('❌ ' + err.message);
      } finally {
        btn.disabled = false;
        btn.textContent = '🔍 Tìm Trên YouTube / Thêm Link';
      }
    }

    async function deleteTrack(ev, id) {
      ev.stopPropagation();
      try {
        await fetch(`/api/tracks/${id}`, {
          method: 'DELETE',
          headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
        });
        allTracks = allTracks.filter(t => t.id !== id);
        visibleTracks = visibleTracks.filter(t => t.id !== id);
        renderTracks();
        showToast('Đã xoá bài khỏi danh sách.');
      } catch {
        showToast('❌ Không xoá được.');
      }
    }

    async function runBenchmark() {
      const badge = document.getElementById('bench-badge');
      badge.textContent = 'Đang đo...';
      try {
        const res = await fetch('/api/benchmark', {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        });
        const d = await res.json();
        document.getElementById('bench-rust-ms').textContent = d.rust_ms + ' ms';
        document.getElementById('bench-php-ms').textContent = d.php_ms + ' ms';
        badge.textContent = `Rust nhanh hơn ${d.speedup}x`;
      } catch {
        badge.textContent = 'Lỗi test';
      }
    }

    function fmtViews(n) {
      const v = Number(n || 0);
      if (!v) return '';
      if (v >= 1_000_000) return (v / 1_000_000).toFixed(1).replace(/\.0$/, '') + 'M views';
      if (v >= 1_000) return Math.round(v / 1_000) + 'K views';
      return v + ' views';
    }

    function renderTracks() {
      document.getElementById('track-count').textContent = visibleTracks.length;
      const grid = document.getElementById('tracks-grid');
      const loadWrap = document.getElementById('load-more-wrap');
      const loadBtn = document.getElementById('btn-load-more');

      if (!visibleTracks.length) {
        grid.innerHTML = `<div class="col-span-full text-center py-12 text-sm text-zinc-500 glass rounded-2xl">Không tìm thấy bài nhạc AI nào khớp từ khoá.</div>`;
        loadWrap.classList.add('hidden');
        return;
      }

      const slice = visibleTracks.slice(0, visibleLimit);
      const remaining = visibleTracks.length - slice.length;
      if (remaining > 0) {
        const nextBatch = Math.min(PAGE_SIZE, remaining);
        loadBtn.textContent = `⬇ Xem thêm ${nextBatch} bài nữa (còn ${remaining} bài)`;
        loadWrap.classList.remove('hidden');
      } else {
        loadWrap.classList.add('hidden');
      }

      grid.innerHTML = slice.map(t => {
        const isPlaying = currentTrack && currentTrack.id === t.id;
        const ytViews = fmtViews(t.youtube_views);
        return `
          <div onclick="loadTrack(visibleTracks.find(x => x.id === ${t.id}), true)"
               class="glass rounded-2xl overflow-hidden cursor-pointer group transition ${isPlaying ? 'ring-2 ring-pink-500 shadow-lg shadow-pink-500/15' : 'hover:border-white/25'}">
            <div class="relative aspect-video bg-black overflow-hidden">
              <img src="${escapeHtml(t.cover_url)}" alt="" class="w-full h-full object-cover group-hover:scale-105 transition duration-300" />
              <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/20 to-transparent"></div>
              <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-black/70 text-amber-300 border border-white/15">
                ${escapeHtml(GENRE_LABELS[t.genre] || t.genre)}
              </span>
              ${ytViews ? `<span class="absolute bottom-2.5 left-2.5 px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-black/75 text-zinc-200 border border-white/10">👁 ${ytViews}</span>` : ''}
              <button onclick="deleteTrack(event, ${t.id})" title="Xoá khỏi danh sách"
                      class="absolute top-2.5 right-2.5 w-7 h-7 rounded-full bg-black/65 text-zinc-300 hover:text-red-400 text-xs opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                ✕
              </button>
              <div class="absolute bottom-2.5 right-2.5 w-10 h-10 rounded-full ${isPlaying ? 'bg-pink-500 text-white' : 'bg-white text-black'} font-bold flex items-center justify-center shadow-lg">
                ${isPlaying ? '❚❚' : '▶'}
              </div>
            </div>
            <div class="p-3.5 space-y-1">
              <h3 class="font-bold text-sm text-white line-clamp-2 leading-snug">${escapeHtml(t.title)}</h3>
              <div class="flex items-center justify-between text-xs text-zinc-400 pt-1">
                <span class="truncate pr-2">${escapeHtml(t.artist)}</span>
                <span class="shrink-0 font-mono text-[11px]">${t.plays || 0} lượt</span>
              </div>
            </div>
          </div>
        `;
      }).join('');
    }

    renderTracks();
    renderHistory();
    const initialHistory = readHistory();
    if (initialHistory.length && !currentTrack) {
      const h0 = initialHistory[0];
      const match = visibleTracks.find(x => x.youtube_id === h0.v);
      loadTrack(match || { id: 0, youtube_id: h0.v, title: h0.t, artist: h0.a, genre: h0.g, plays: 0 }, false);
    } else if (visibleTracks.length && !currentTrack) {
      loadTrack(visibleTracks[0], false);
    }
  </script>
</body>
</html>
