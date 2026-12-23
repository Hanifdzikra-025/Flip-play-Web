(function () {
  const apiBaseUrl = window.FLIPPLAY_CONFIG.apiBaseUrl.replace(/\/+$/, "");

  function clearSession() {
    localStorage.removeItem("token");
    localStorage.removeItem("userRole");
    localStorage.removeItem("userId");
    localStorage.removeItem("userName");
  }

  async function apiFetch(endpoint, options = {}) {
    const {
      redirectOnUnauthorized = true,
      ...fetchOptions
    } = options;
    const headers = new Headers(fetchOptions.headers || {});
    const token = localStorage.getItem("token");

    headers.set("Accept", "application/json");
    if (token) {
      headers.set("Authorization", `Bearer ${token}`);
    }

    if (
      fetchOptions.body &&
      !(fetchOptions.body instanceof FormData) &&
      !headers.has("Content-Type")
    ) {
      headers.set("Content-Type", "application/json");
    }

    let response;
    try {
      response = await fetch(
        `${apiBaseUrl}/${String(endpoint).replace(/^\/+/, "")}`,
        { ...fetchOptions, headers }
      );
    } catch (error) {
      if (error instanceof TypeError) {
        throw new Error(
          "Backend tidak dapat dijangkau. Pastikan Laravel berjalan dan URL API sudah benar."
        );
      }
      throw error;
    }

    if (response.status === 401 && redirectOnUnauthorized) {
      clearSession();
      sessionStorage.setItem(
        "flipplay_flash",
        "Sesi berakhir atau tidak valid. Silakan masuk kembali."
      );
      window.location.replace("./auth.html?message=expired");
    }

    let body = null;
    if (response.status !== 204) {
      const contentType = response.headers.get("content-type") || "";
      if (contentType.includes("application/json")) {
        body = await response.json();
      } else {
        const text = await response.text();
        body = text ? { message: text } : null;
      }
    }

    if (!response.ok) {
      const error = new Error(
        body?.message || `Permintaan gagal (HTTP ${response.status}).`
      );
      error.status = response.status;
      error.body = body;
      throw error;
    }

    return body;
  }

  window.FlipPlay = window.FlipPlay || {};
  window.FlipPlay.apiFetch = apiFetch;
  window.FlipPlay.clearSession = clearSession;
  window.FlipPlay.apiBaseUrl = apiBaseUrl;
})();
