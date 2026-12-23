(function () {
  const mediaGrid = document.getElementById("mediaGrid");
  const catalogStatus = document.getElementById("catalogStatus");
  const searchInput = document.getElementById("catalogSearch");
  const filterButtons = document.querySelectorAll("[data-type]");
  const fallbackImages = {
    anime: "./images/anime.jpg",
    drama: "./images/drama.jpg",
    manga: "./images/manga.jpg",
    novel: "./images/novel.jpg"
  };
  const typeLabels = {
    anime: "Anime",
    drama: "Drama",
    manga: "Manga",
    novel: "Light Novel"
  };

  let mediaItems = [];
  let selectedType = "all";

  function safeImageUrl(value) {
    if (!value) return "";
    try {
      const url = new URL(value, window.location.href);
      return ["http:", "https:"].includes(url.protocol) ? url.href : "";
    } catch {
      return "";
    }
  }

  function createMediaCard(media) {
    const card = document.createElement("article");
    card.className = "media-card";

    const image = document.createElement("img");
    image.className = "media-cover";
    image.src =
      safeImageUrl(media.thumbnail_url) ||
      fallbackImages[media.type] ||
      "./images/hero.jpg";
    image.alt = `Sampul ${media.title}`;
    image.loading = "lazy";
    image.addEventListener("error", function () {
      image.src = fallbackImages[media.type] || "./images/hero.jpg";
    }, { once: true });

    const body = document.createElement("div");
    body.className = "media-card-body";

    const meta = document.createElement("div");
    meta.className = "media-meta";
    const type = document.createElement("span");
    type.className = "type-pill";
    type.textContent = typeLabels[media.type] || media.type || "Konten";
    const year = document.createElement("span");
    year.textContent = media.year ? String(media.year) : "";
    meta.append(type, year);

    const title = document.createElement("h3");
    title.textContent = media.title || "Tanpa judul";

    const description = document.createElement("p");
    description.className = "media-description";
    description.textContent =
      media.description || media.genre || media.author || "Cerita baru menantimu.";

    body.append(meta, title, description);
    card.append(image, body);
    return card;
  }

  function renderCatalog() {
    const keyword = searchInput.value.trim().toLocaleLowerCase();
    const visibleItems = mediaItems.filter((media) => {
      const matchesType = selectedType === "all" || media.type === selectedType;
      const searchableText = [
        media.title,
        media.genre,
        media.author,
        media.description
      ].filter(Boolean).join(" ").toLocaleLowerCase();
      return matchesType && searchableText.includes(keyword);
    });

    mediaGrid.replaceChildren(...visibleItems.map(createMediaCard));
    if (!visibleItems.length) {
      catalogStatus.textContent = mediaItems.length
        ? "Tidak ada konten yang cocok. Coba kata kunci atau kategori lain."
        : "Belum ada konten di katalog.";
      return;
    }
    catalogStatus.textContent =
      `Menampilkan ${visibleItems.length} dari ${mediaItems.length} konten.`;
  }

  async function loadCatalog() {
    catalogStatus.textContent = "Memuat katalog...";
    mediaGrid.replaceChildren();
    try {
      const result = await window.FlipPlay.apiFetch("/media");
      if (!Array.isArray(result?.data)) {
        throw new Error("Respons katalog dari API tidak sesuai format.");
      }
      mediaItems = result.data;
      renderCatalog();
    } catch (error) {
      catalogStatus.textContent = error.message;
      const retryButton = document.createElement("button");
      retryButton.className = "text-button";
      retryButton.type = "button";
      retryButton.textContent = "Coba lagi";
      retryButton.addEventListener("click", loadCatalog);
      catalogStatus.append(" ", retryButton);
    }
  }

  function renderAccountNav() {
    const accountNav = document.getElementById("accountNav");
    const token = localStorage.getItem("token");
    const role = localStorage.getItem("userRole");
    accountNav.replaceChildren();

    if (!token) {
      const loginLink = document.createElement("a");
      loginLink.className = "button button-outline";
      loginLink.href = "./auth.html";
      loginLink.textContent = "Masuk / Daftar";
      accountNav.append(loginLink);
      return;
    }

    if (role === "creator") {
      const studioLink = document.createElement("a");
      studioLink.className = "button button-outline";
      studioLink.href = "./studio.html";
      studioLink.textContent = "Creator Studio";
      accountNav.append(studioLink);
    }

    const logoutButton = document.createElement("button");
    logoutButton.className = "button button-primary";
    logoutButton.type = "button";
    logoutButton.textContent = "Keluar";
    logoutButton.addEventListener("click", async function () {
      logoutButton.disabled = true;
      let logoutError = null;
      try {
        await window.FlipPlay.apiFetch("/auth/logout", {
          method: "POST",
          redirectOnUnauthorized: false
        });
      } catch (error) {
        logoutError = error.message;
      } finally {
        window.FlipPlay.clearSession();
        if (logoutError) {
          sessionStorage.setItem("flipplay_flash", logoutError);
          window.location.assign("./auth.html?message=logout");
        } else {
          window.location.reload();
        }
      }
    });
    accountNav.append(logoutButton);
  }

  filterButtons.forEach((button) => {
    button.addEventListener("click", function () {
      selectedType = button.dataset.type || "all";
      filterButtons.forEach((item) => {
        const isActive = item === button;
        item.classList.toggle("is-active", isActive);
        item.setAttribute("aria-pressed", String(isActive));
      });
      renderCatalog();
    });
  });

  searchInput.addEventListener("input", renderCatalog);
  renderAccountNav();
  loadCatalog();
})();
