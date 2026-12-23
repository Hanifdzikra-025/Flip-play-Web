(function () {
  const form = document.getElementById("mediaForm");
  const formHeading = document.getElementById("formHeading");
  const formStatus = document.getElementById("formStatus");
  const submitButton = document.getElementById("submitMedia");
  const cancelEditButton = document.getElementById("cancelEdit");
  const currentThumbnail = document.getElementById("currentThumbnail");
  const studioStatus = document.getElementById("studioStatus");
  const mediaGrid = document.getElementById("studioMediaGrid");
  const creatorName = document.getElementById("creatorName");
  const logoutButton = document.getElementById("logoutButton");
  const refreshButton = document.getElementById("refreshMedia");
  const fallbackImages = {
    anime: "./images/anime.jpg",
    drama: "./images/drama.jpg",
    manga: "./images/manga.jpg",
    novel: "./images/novel.jpg"
  };
  let editingMediaId = null;

  function redirectToLogin(reason) {
    window.location.replace(`./auth.html?message=${reason}`);
  }

  function safeImageUrl(value) {
    if (!value) return "";
    try {
      const url = new URL(value, window.location.href);
      return ["http:", "https:"].includes(url.protocol) ? url.href : "";
    } catch {
      return "";
    }
  }

  function clearFieldErrors() {
    form.querySelectorAll(".field-error").forEach((item) => {
      item.textContent = "";
    });
    form.querySelectorAll("[aria-invalid='true']").forEach((item) => {
      item.removeAttribute("aria-invalid");
    });
  }

  function showFieldErrors(errors) {
    Object.entries(errors || {}).forEach(([field, messages]) => {
      const input = form.elements.namedItem(field);
      const error = form.querySelector(`[data-error-for="${field}"]`);
      if (input instanceof HTMLElement) input.setAttribute("aria-invalid", "true");
      if (error) error.textContent = Array.isArray(messages) ? messages[0] : String(messages);
    });
  }

  function createStudioCard(media) {
    const card = document.createElement("article");
    card.className = "studio-media-card";

    const image = document.createElement("img");
    image.className = "studio-cover";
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
    body.className = "studio-card-body";
    const type = document.createElement("span");
    type.className = "type-pill";
    type.textContent = media.type || "Konten";
    const title = document.createElement("h3");
    title.textContent = media.title || "Tanpa judul";
    const summary = document.createElement("p");
    summary.className = "media-description";
    summary.textContent = [media.genre, media.year, media.author]
      .filter(Boolean).join(" · ") || "Detail belum ditambahkan.";

    const actions = document.createElement("div");
    actions.className = "studio-card-actions";
    const editButton = document.createElement("button");
    editButton.className = "button button-quiet";
    editButton.type = "button";
    editButton.textContent = "Edit";
    editButton.addEventListener("click", () => beginEdit(media));
    const deleteButton = document.createElement("button");
    deleteButton.className = "button button-danger";
    deleteButton.type = "button";
    deleteButton.textContent = "Hapus";
    deleteButton.addEventListener("click", () => deleteMedia(media));

    actions.append(editButton, deleteButton);
    body.append(type, title, summary, actions);
    card.append(image, body);
    return card;
  }

  function renderMedia(items) {
    mediaGrid.replaceChildren(...items.map(createStudioCard));
    studioStatus.textContent = items.length
      ? `${items.length} konten tersedia di katalog.`
      : "Belum ada konten. Tambahkan konten pertama melalui formulir.";
  }

  async function loadMedia() {
    studioStatus.textContent = "Memuat konten...";
    mediaGrid.replaceChildren();
    try {
      const result = await window.FlipPlay.apiFetch("/creator/studio/media");
      if (!Array.isArray(result?.data)) {
        throw new Error("Respons Creator Studio dari API tidak sesuai format.");
      }
      renderMedia(result.data);
    } catch (error) {
      studioStatus.textContent = error.status === 403
        ? "Akses ditolak. Akun ini tidak memiliki role creator."
        : error.message;
    }
  }

  function beginEdit(media) {
    editingMediaId = media.id;
    for (const field of ["title", "type", "genre", "year", "episodes", "author", "description"]) {
      form.elements.namedItem(field).value = media[field] ?? "";
    }
    form.elements.namedItem("thumbnail").value = "";
    formHeading.textContent = "Ubah konten";
    submitButton.textContent = "Simpan perubahan";
    cancelEditButton.hidden = false;
    currentThumbnail.textContent = media.thumbnail_url
      ? "Sampul saat ini akan dipertahankan jika kamu tidak memilih file baru."
      : "Konten ini belum memiliki sampul.";
    clearFieldErrors();
    formStatus.textContent = "";
    form.elements.namedItem("title").focus();
  }

  function cancelEdit() {
    editingMediaId = null;
    form.reset();
    formHeading.textContent = "Tambahkan konten";
    submitButton.textContent = "Simpan konten";
    cancelEditButton.hidden = true;
    currentThumbnail.textContent = "";
    clearFieldErrors();
    formStatus.textContent = "";
  }

  async function submitMedia(event) {
    event.preventDefault();
    clearFieldErrors();
    submitButton.disabled = true;
    cancelEditButton.disabled = true;
    submitButton.textContent = editingMediaId ? "Menyimpan..." : "Mengunggah...";
    formStatus.textContent = "Mengirim konten ke API...";

    const formData = new FormData(form);
    const endpoint = editingMediaId
      ? `/creator/studio/media/${editingMediaId}`
      : "/creator/studio/media";
    if (editingMediaId) formData.append("_method", "PATCH");

    try {
      await window.FlipPlay.apiFetch(endpoint, {
        method: "POST",
        body: formData
      });
      formStatus.textContent = editingMediaId
        ? "Konten berhasil diperbarui."
        : "Konten berhasil ditambahkan.";
      cancelEdit();
      formStatus.textContent = "Konten berhasil disimpan.";
      await loadMedia();
      window.dispatchEvent(new Event("flipplay:media-updated"));
    } catch (error) {
      if (error.status === 422) {
        showFieldErrors(error.body?.errors);
        formStatus.textContent = "Periksa kembali data yang ditandai.";
      } else if (error.status === 403) {
        formStatus.textContent = "Akses ditolak. Hanya creator yang dapat mengelola konten.";
      } else {
        formStatus.textContent = error.message;
      }
    } finally {
      submitButton.disabled = false;
      cancelEditButton.disabled = false;
      submitButton.textContent = editingMediaId ? "Simpan perubahan" : "Simpan konten";
    }
  }

  async function deleteMedia(media) {
    if (!window.confirm(`Hapus "${media.title}"? Tindakan ini tidak dapat dibatalkan.`)) return;
    studioStatus.textContent = `Menghapus ${media.title}...`;
    try {
      await window.FlipPlay.apiFetch(`/creator/studio/media/${media.id}`, {
        method: "DELETE"
      });
      if (editingMediaId === media.id) cancelEdit();
      studioStatus.textContent = "Konten berhasil dihapus.";
      await loadMedia();
      window.dispatchEvent(new Event("flipplay:media-updated"));
    } catch (error) {
      studioStatus.textContent = error.status === 403
        ? "Akses ditolak. Hanya creator yang dapat menghapus konten."
        : error.message;
    }
  }

  async function logout() {
    logoutButton.disabled = true;
    try {
      await window.FlipPlay.apiFetch("/auth/logout", {
        method: "POST",
        redirectOnUnauthorized: false
      });
    } catch (error) {
      sessionStorage.setItem("flipplay_flash", error.message);
    } finally {
      window.FlipPlay.clearSession();
      window.location.replace("./auth.html");
    }
  }

  async function guardCreatorRoute() {
    if (!localStorage.getItem("token")) {
      sessionStorage.setItem("flipplay_flash", "Silakan masuk dengan akun creator untuk membuka Creator Studio.");
      redirectToLogin("creator");
      return;
    }

    try {
      const result = await window.FlipPlay.apiFetch("/auth/me");
      const user = result?.user;
      if (!user || user.role !== "creator") {
        sessionStorage.setItem("flipplay_flash", "Halaman Creator Studio hanya tersedia untuk akun creator.");
        redirectToLogin("creator");
        return;
      }
      creatorName.textContent = user.name;
      await loadMedia();
    } catch (error) {
      if (error.status === 403) {
        studioStatus.textContent = "Akses ditolak. Hanya creator yang dapat membuka Creator Studio.";
      } else if (error.status !== 401) {
        studioStatus.textContent = error.message;
      }
    }
  }

  form.addEventListener("submit", submitMedia);
  cancelEditButton.addEventListener("click", cancelEdit);
  refreshButton.addEventListener("click", loadMedia);
  logoutButton.addEventListener("click", logout);
  guardCreatorRoute();
})();
