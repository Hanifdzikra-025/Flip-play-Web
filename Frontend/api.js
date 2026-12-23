const API_URL = "https://graphql.anilist.co";
const ANIME_QUERY = `
  query {
    Page(page: 1, perPage: 24) {
      media(type: ANIME, sort: POPULARITY_DESC) {
        title {
          english
          romaji
        }
        genres
        episodes
        averageScore
        description(asHtml: false)
        siteUrl
        coverImage {
          extraLarge
          large
        }
      }
    }
  }
`;

const animeGrid = document.getElementById("animeGrid");
const searchInput = document.getElementById("searchInput");
const statusMessage = document.getElementById("statusMessage");
const vibeButtons = document.querySelectorAll("[data-vibe]");

let animeList = [];
let currentVibe = "all";
let fetchState = "loading";
let cardsRendered = false;

async function fetchAnime() {
  fetchState = "loading";
  renderAnime();

  try {
    const response = await fetch(API_URL, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json"
      },
      body: JSON.stringify({ query: ANIME_QUERY })
    });

    const result = await response.json();
    if (!response.ok) {
      const apiError = result.errors?.[0]?.message;
      throw new Error(
        apiError || `Permintaan API gagal dengan status ${response.status}.`
      );
    }

    if (!Array.isArray(result.data?.Page?.media)) {
      throw new Error("Format data dari API tidak sesuai.");
    }

    animeList = result.data.Page.media.map((anime) => ({
      title: anime.title?.english || anime.title?.romaji || "Judul tidak tersedia",
      genres: Array.isArray(anime.genres) ? anime.genres : [],
      episodes: anime.episodes,
      score: anime.averageScore == null ? null : anime.averageScore / 10,
      synopsis: (anime.description || "Sinopsis belum tersedia.")
        .replace(/<br\s*\/?>/gi, " ")
        .replace(/<[^>]*>/g, " ")
        .replace(/\s+/g, " ")
        .trim(),
      url: anime.siteUrl,
      images: {
        jpg: {
          large_image_url:
            anime.coverImage?.extraLarge || anime.coverImage?.large || ""
        }
      }
    }));
    fetchState = "success";
    renderAnime();
  } catch (error) {
    fetchState = "error";
    renderAnime();
    console.error("Fetch error:", error);
  }
}

function renderAnime() {
  if (fetchState === "loading") {
    statusMessage.textContent = "Memuat data anime...";
    animeGrid.innerHTML = "";
    return;
  }

  if (fetchState === "error") {
    statusMessage.textContent =
      "Gagal memuat anime. Periksa koneksi internet, lalu muat ulang halaman.";
    animeGrid.innerHTML = "";
    return;
  }

  if (animeList.length === 0) {
    statusMessage.textContent = "Data anime belum tersedia.";
    animeGrid.innerHTML = "";
    return;
  }

  if (!cardsRendered) {
    animeGrid.innerHTML = animeList
      .map((anime, index) => createAnimeCardMarkup(anime, index))
      .join("") + `
        <p
          id="emptyMessage"
          class="col-span-full py-10 text-center text-muted"
          hidden
        >
          Anime tidak ditemukan. Coba kata kunci atau vibe lain.
        </p>
      `;
    cardsRendered = true;
  }

  const keyword = searchInput.value.toLowerCase().trim();

  const filteredAnime = animeList.filter((anime) => {
    const title = String(anime.title || "").toLowerCase();
    const genres = Array.isArray(anime.genres) ? anime.genres : [];

    const matchesSearch = title.includes(keyword);

    let matchesVibe = true;

    if (currentVibe === "energy") {
      matchesVibe = genres.includes("Action") || genres.includes("Adventure");
    } else if (currentVibe === "melancholy") {
      matchesVibe = genres.includes("Drama") || genres.includes("Romance");
    } else if (currentVibe === "binge") {
      // Anime pendek, maksimal 24 episode
      matchesVibe =
        anime.episodes !== null &&
        anime.episodes > 0 &&
        anime.episodes <= 24;
    }

    return matchesSearch && matchesVibe;
  });

  const visibleAnime = new Set(filteredAnime);
  animeGrid.querySelectorAll("[data-anime-index]").forEach((card) => {
    const anime = animeList[Number(card.dataset.animeIndex)];
    card.hidden = !visibleAnime.has(anime);
  });

  const emptyMessage = document.getElementById("emptyMessage");
  emptyMessage.hidden = filteredAnime.length > 0;

  statusMessage.textContent =
    `Menampilkan ${filteredAnime.length} dari ${animeList.length} anime.`;
}

function createAnimeCardMarkup(anime, index) {
  const image = escapeHTML(getSafeHttpsUrl(anime.images?.jpg?.large_image_url));
  const detailUrl = escapeHTML(getSafeHttpsUrl(anime.url));
  const title = escapeHTML(anime.title || "Judul tidak tersedia");
  const score = anime.score ?? "Belum ada";
  const episodes = anime.episodes ?? "Belum diketahui";
  const synopsis = escapeHTML(anime.synopsis || "Sinopsis belum tersedia.");
  const synopsisToggle = anime.synopsis?.length > 180
    ? `<button
        type="button"
        data-synopsis-toggle
        aria-expanded="false"
        class="mb-4 text-sm font-semibold text-primary hover:text-secondary"
      >
        Baca selengkapnya
      </button>`
    : "";
  const imageMarkup = image
    ? `<img
        src="${image}"
        alt="${title}"
        class="h-64 w-full object-cover"
        loading="lazy"
      >`
    : "";
  const detailLink = detailUrl
    ? `<a
        href="${detailUrl}"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-block rounded-lg bg-primary px-4 py-2 font-semibold text-white hover:bg-secondary"
      >
        Lihat Detail
      </a>`
    : "";

  return `
    <article
      data-anime-index="${index}"
      class="overflow-hidden rounded-2xl border border-slate-700 bg-surface transition duration-300 hover:-translate-y-1 hover:border-primary"
    >
      ${imageMarkup}

      <div class="p-5">
        <h3 class="mb-2 text-lg font-bold">${title}</h3>

        <p class="mb-2 text-sm text-primary">
          ⭐ ${score} &nbsp; | &nbsp; ${episodes} episode
        </p>

        <p class="synopsis mb-2 text-sm leading-6 text-muted">
          ${synopsis}
        </p>

        ${synopsisToggle}
        ${detailLink}
      </div>
    </article>
  `;
}

function getSafeHttpsUrl(value) {
  try {
    const url = new URL(value);
    return url.protocol === "https:" ? url.href : "";
  } catch {
    return "";
  }
}

function escapeHTML(text) {
  return String(text).replace(/[&<>"']/g, (character) => {
    const entities = {
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#39;"
    };

    return entities[character];
  });
}

searchInput.addEventListener("input", renderAnime);

animeGrid.addEventListener("click", (event) => {
  const toggle = event.target.closest("[data-synopsis-toggle]");
  if (!toggle) {
    return;
  }

  const synopsis = toggle.previousElementSibling;
  const isExpanded = synopsis.classList.toggle("is-expanded");
  toggle.setAttribute("aria-expanded", String(isExpanded));
  toggle.textContent = isExpanded ? "Tampilkan lebih sedikit" : "Baca selengkapnya";
});

vibeButtons.forEach((button) => {
  button.addEventListener("click", () => {
    currentVibe = button.dataset.vibe || "all";

    // Menandai tombol yang sedang aktif
    vibeButtons.forEach((item) => {
      item.classList.remove("bg-primary");
      item.classList.add("bg-surface");
      item.setAttribute("aria-pressed", "false");
    });

    button.classList.remove("bg-surface");
    button.classList.add("bg-primary");
    button.setAttribute("aria-pressed", "true");

    renderAnime();
  });
});

fetchAnime();
