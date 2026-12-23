(function () {
  const categories = {
    anime: { label: "Anime", type: "anime" },
    drama: { label: "Drama", type: "drama" },
    manga: { label: "Manga", type: "manga" },
    novel: { label: "Light Novel", type: "novel" }
  };
  const categoryKey = new URLSearchParams(window.location.search).get("category");
  const category = categories[categoryKey];
  const categoryTitle = document.getElementById("categoryTitle");
  const categorySource = document.getElementById("categorySource");
  const searchInput = document.getElementById("searchInput");
  const statusMessage = document.getElementById("statusMessage");
  const contentGrid = document.getElementById("contentGrid");
  const fallbackImages = {
    anime: "./images/anime.jpg",
    drama: "./images/drama.jpg",
    manga: "./images/manga.jpg",
    novel: "./images/novel.jpg"
  };
  let entries = [];

  function safeImageUrl(value) {
    if (!value) return "";
    try {
      const url = new URL(value, window.location.href);
      return ["http:", "https:"].includes(url.protocol) ? url.href : "";
    } catch {
      return "";
    }
  }

  function createCard(item) {
    const card = document.createElement("article");
    card.className = "media-card";

    const image = document.createElement("img");
    image.className = "media-cover";
    image.src =
      safeImageUrl(item.thumbnail_url) ||
      fallbackImages[item.type] ||
      "./images/hero.jpg";
    image.alt = `Sampul ${item.title}`;
    image.loading = "lazy";
    image.addEventListener("error", function () {
      image.src = fallbackImages[item.type] || "./images/hero.jpg";
    }, { once: true });

    const body = document.createElement("div");
    body.className = "media-card-body";
    const meta = document.createElement("div");
    meta.className = "media-meta";
    const genre = document.createElement("span");
    genre.className = "type-pill";
    genre.textContent = item.genre || category.label;
    const year = document.createElement("span");
    year.textContent = item.year ? String(item.year) : "";

    const title = document.createElement("h2");
    title.textContent = item.title || "Tanpa judul";
    const detail = document.createElement("p");
    detail.className = "media-description";
    detail.textContent =
      item.description || item.author || "Cerita baru menantimu.";

    meta.append(genre, year);
    body.append(meta, title, detail);
    card.append(image, body);
    return card;
  }

  function renderEntries() {
    const keyword = searchInput.value.trim().toLocaleLowerCase();
    const matching = entries.filter((item) =>
      [
        item.title,
        item.genre,
        item.author,
        item.description
      ].filter(Boolean).join(" ").toLocaleLowerCase().includes(keyword)
    );
    contentGrid.replaceChildren(...matching.map(createCard));
    statusMessage.textContent = matching.length
      ? `Menampilkan ${matching.length} dari ${entries.length} ${category.label}.`
      : `Belum ada ${category.label} yang cocok dengan pencarian.`;
  }

  async function loadCategory() {
    if (!category) {
      categoryTitle.textContent = "Kategori tidak ditemukan";
      categorySource.textContent = "Pilih kategori dari halaman utama FlipPlay.";
      statusMessage.textContent = "";
      searchInput.hidden = true;
      return;
    }

    document.title = `${category.label} | FlipPlay`;
    categoryTitle.textContent = category.label;
    categorySource.textContent = "Konten dari katalog API FlipPlay.";
    statusMessage.textContent = `Memuat daftar ${category.label}...`;
    try {
      const result = await window.FlipPlay.apiFetch("/media");
      if (!Array.isArray(result?.data)) {
        throw new Error("Respons katalog dari API tidak sesuai format.");
      }
      entries = result.data.filter((item) => item.type === category.type);
      renderEntries();
    } catch (error) {
      statusMessage.textContent = error.message;
    }
  }

  searchInput.addEventListener("input", renderEntries);
  loadCategory();
})();
