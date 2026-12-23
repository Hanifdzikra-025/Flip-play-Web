(function () {
  const notice = document.getElementById("authNotice");
  const loginForm = document.getElementById("loginForm");
  const registerForm = document.getElementById("registerForm");

  function showNotice(message) {
    notice.hidden = !message;
    notice.textContent = message || "";
  }

  function clearErrors(form) {
    form.querySelectorAll(".field-error").forEach((item) => {
      item.textContent = "";
    });
    form.querySelectorAll("[aria-invalid='true']").forEach((item) => {
      item.removeAttribute("aria-invalid");
    });
  }

  function showErrors(form, prefix, errors) {
    Object.entries(errors || {}).forEach(([field, messages]) => {
      const input = form.elements.namedItem(field);
      const error = form.querySelector(`[data-error-for="${prefix}-${field}"]`);
      if (input instanceof HTMLElement) input.setAttribute("aria-invalid", "true");
      if (error) error.textContent = Array.isArray(messages) ? messages[0] : String(messages);
    });
  }

  function showErrorMessage(status, error) {
    if (error.status === 422) {
      showErrors(status.form, status.prefix, error.body?.errors);
      status.element.textContent = "Periksa kembali data yang ditandai.";
      return;
    }
    status.element.textContent = error.message;
  }

  function saveSession(result) {
    localStorage.setItem("token", result.token);
    localStorage.setItem("userRole", result.user.role);
    localStorage.setItem("userId", String(result.user.id));
    localStorage.setItem("userName", result.user.name);
  }

  async function login(email, password) {
    const result = await window.FlipPlay.apiFetch("/auth/login", {
      method: "POST",
      body: JSON.stringify({ email, password }),
      redirectOnUnauthorized: false
    });
    if (!result?.token || !result?.user) {
      throw new Error("Respons login API tidak menyertakan token atau data pengguna.");
    }
    saveSession(result);
    window.location.assign(result.user.role === "creator" ? "./studio.html" : "./index.html");
  }

  loginForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    clearErrors(loginForm);
    const submitButton = loginForm.querySelector("button[type='submit']");
    const status = document.getElementById("loginStatus");
    const data = new FormData(loginForm);
    submitButton.disabled = true;
    submitButton.textContent = "Memproses...";
    status.textContent = "Sedang masuk...";
    try {
      await login(String(data.get("email") || ""), String(data.get("password") || ""));
    } catch (error) {
      showErrorMessage({
        element: status,
        form: loginForm,
        prefix: "login"
      }, error);
    } finally {
      submitButton.disabled = false;
      submitButton.textContent = "Masuk";
    }
  });

  registerForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    clearErrors(registerForm);
    const submitButton = registerForm.querySelector("button[type='submit']");
    const status = document.getElementById("registerStatus");
    const data = new FormData(registerForm);
    const payload = Object.fromEntries(data.entries());
    submitButton.disabled = true;
    submitButton.textContent = "Mendaftarkan...";
    status.textContent = "Membuat akun...";
    try {
      await window.FlipPlay.apiFetch("/auth/register", {
        method: "POST",
        body: JSON.stringify(payload),
        redirectOnUnauthorized: false
      });
      status.textContent = "Akun berhasil dibuat. Menyiapkan sesi...";
      await login(String(data.get("email") || ""), String(data.get("password") || ""));
    } catch (error) {
      showErrorMessage({
        element: status,
        form: registerForm,
        prefix: "register"
      }, error);
    } finally {
      submitButton.disabled = false;
      submitButton.textContent = "Buat akun";
    }
  });

  const queryMessage = new URLSearchParams(window.location.search).get("message");
  const flashMessage = sessionStorage.getItem("flipplay_flash");
  if (flashMessage) sessionStorage.removeItem("flipplay_flash");
  if (queryMessage === "expired") {
    showNotice(flashMessage || "Sesi berakhir atau tidak valid. Silakan masuk kembali.");
  } else if (queryMessage === "creator") {
    showNotice("Halaman Creator Studio hanya tersedia untuk akun creator. Silakan masuk dengan akun yang sesuai.");
  } else if (queryMessage === "logout") {
    showNotice(
      flashMessage
        ? `Token di browser sudah dihapus, tetapi endpoint logout gagal: ${flashMessage}`
        : "Token di browser sudah dihapus. Server tidak mengonfirmasi logout."
    );
  } else if (flashMessage) {
    showNotice(flashMessage);
  }
})();
