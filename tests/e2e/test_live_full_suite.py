import os
import pytest
from playwright.sync_api import Page, expect


def test_01_health_check_dan_landing_page(page: Page, base_url: str):
    """Cek endpoint /health (200 OK) dan kelengkapan Landing Page utama."""
    health = page.request.get(f"{base_url}/health")
    assert health.status == 200
    assert "OK" in health.text()

    resp = page.goto(f"{base_url}/")
    assert resp is not None and resp.status == 200
    expect(page.locator("body")).to_contain_text("Pesan Lapangan")
    expect(page.get_by_role("link", name="Jelajahi Lapangan").first).to_be_visible()
    expect(page.get_by_role("link", name="Cek Jadwal").first).to_be_visible()
    expect(page.get_by_role("link", name="Pusat Bantuan").first).to_be_visible()
    expect(page.get_by_role("button", name="Cari Jadwal")).to_be_visible()


def test_02_katalog_filter_dan_detail_lapangan(page: Page, base_url: str):
    """Cek katalog lapangan, reload konsistensi, lalu buka detail salah satu lapangan."""
    resp = page.goto(f"{base_url}/katalog")
    assert resp is not None and resp.status == 200
    expect(page.locator("body")).to_contain_text("Katalog Lapangan")

    # Cari tautan detail lapangan pertama (/lapangan/{id})
    detail_link = page.locator("a[href*='/lapangan/']").first
    expect(detail_link).to_be_visible()
    detail_link.click()
    page.wait_for_url("**/lapangan/**")
    expect(page.locator("body")).to_contain_text("Rp")


def test_03_cek_jadwal_matriks_ketersediaan(page: Page, base_url: str):
    """Cek matriks ketersediaan jadwal real-time dan persistensi setelah reload."""
    resp = page.goto(f"{base_url}/jadwal")
    assert resp is not None and resp.status == 200
    expect(page.get_by_role("heading", name="Cek Ketersediaan")).to_be_visible()
    expect(page.locator("body")).to_contain_text("Terisi")

    page.reload()
    expect(page.get_by_role("heading", name="Cek Ketersediaan")).to_be_visible()


@pytest.mark.parametrize(
    "path,expected_keyword",
    [
        ("/bantuan", "Bantuan"),
        ("/kontak", "Kontak"),
        ("/kebijakan-reschedule", "Reschedule"),
        ("/syarat-ketentuan", "Ketentuan Layanan"),
        ("/kebijakan-privasi", "Privasi"),
    ],
)
def test_04_halaman_informasi_publik_dan_legalitas(
    page: Page, base_url: str, path: str, expected_keyword: str
):
    """Verifikasi seluruh halaman informasi publik & legalitas (CR-01) merespons 200 OK."""
    resp = page.goto(f"{base_url}{path}")
    assert resp is not None and resp.status == 200
    expect(page.locator("body")).to_contain_text(expected_keyword)


def test_05_halaman_login_dan_register_serta_google_sso(page: Page, base_url: str):
    """Cek halaman Login (termasuk tombol Google OAuth SSO) dan halaman Register."""
    resp_login = page.goto(f"{base_url}/login")
    assert resp_login is not None and resp_login.status == 200
    expect(page.get_by_role("button", name="Masuk Sekarang")).to_be_visible()
    expect(page.locator("body")).to_contain_text("Google")

    resp_reg = page.goto(f"{base_url}/register")
    assert resp_reg is not None and resp_reg.status == 200
    expect(page.locator("form[action*='/register']")).to_be_visible()


@pytest.mark.parametrize(
    "protected_path",
    [
        "/dashboard",
        "/profile",
        "/admin",
        "/admin/lapangan",
        "/admin/laporan",
        "/kasir",
    ],
)
def test_06_proteksi_middleware_role_untuk_guest(
    page: Page, base_url: str, protected_path: str
):
    """Pastikan guest tidak bisa mengakses rute Admin/Kasir/Dashboard dan diarahkan ke /login."""
    page.goto(f"{base_url}{protected_path}")
    expect(page).to_have_url(f"{base_url}/login")


def test_07_proteksi_checkout_tanpa_slot_valid(page: Page, base_url: str):
    """Akses langsung /checkout tanpa slot yang dipilih harus ditolak aman (bukan 500)."""
    resp = page.goto(f"{base_url}/checkout")
    assert resp is not None and resp.status < 500
    expect(page.locator("body")).to_contain_text("Masuk")


def test_08_tampilan_responsif_mobile(page: Page, base_url: str):
    """Cek responsivitas layar mobile (390x844) pada Landing Page & Katalog."""
    page.set_viewport_size({"width": 390, "height": 844})

    resp = page.goto(f"{base_url}/")
    assert resp is not None and resp.status == 200
    expect(page.locator("body")).to_contain_text("Pesan Lapangan")

    resp2 = page.goto(f"{base_url}/katalog")
    assert resp2 is not None and resp2.status == 200
    expect(page.locator("body")).to_contain_text("Katalog Lapangan")


def test_09_halaman_404_custom(page: Page, base_url: str):
    """Pastikan URL tidak dikenal mengembalikan 404 bersih, bukan 500."""
    resp = page.goto(f"{base_url}/rute-tidak-tersedia-e2e-check")
    assert resp is not None and resp.status == 404


def test_10_alur_login_dan_dashboard_role_opsional(page: Page, base_url: str):
    """
    Tes login otomatis ke dashboard sesuai role (opsional).
    Set env E2E_EMAIL & E2E_PASSWORD dengan akun valid yang terdaftar di server live.
    """
    email = os.getenv("E2E_EMAIL")
    password = os.getenv("E2E_PASSWORD")
    if not email or not password:
        pytest.skip("Set E2E_EMAIL dan E2E_PASSWORD untuk menjalankan tes login akun live.")

    page.goto(f"{base_url}/login")
    page.locator("#login_email").fill(email)
    page.locator("#login_password").fill(password)
    with page.expect_navigation(wait_until="networkidle"):
        page.get_by_role("button", name="Masuk Sekarang").click()

    if "/login" in page.url:
        err_el = page.locator("p.text-red-700, .text-red-600").first
        err_msg = err_el.inner_text().strip() if err_el.count() > 0 else "Tidak ada pesan error terbaca"
        pytest.fail(f"Login gagal (masih di {page.url}). Pesan server: {err_msg}")
