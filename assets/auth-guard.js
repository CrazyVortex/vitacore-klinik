(function () {
    const rolEtiketleri = {
        admin: 'Yönetici',
        doktor: 'Doktor',
        danisma: 'Hemşire',
        hasta: 'Hasta'
    };

    const rolHedefSayfalari = {
        admin: 'yonetim.html',
        doktor: 'muayene.html',
        danisma: 'dashboard.html',
        hasta: 'randevular.html'
    };

    function kullaniciGetir() {
        const raw = localStorage.getItem('vitacore_user');
        if (!raw) return null;
        try {
            return JSON.parse(raw);
        } catch {
            return null;
        }
    }

    function cikisYap() {
        localStorage.removeItem('vitacore_user');
        window.location.href = 'login.html';
    }

    function arayuzKullaniciBilgisiGuncelle(user) {
        const rozet = document.getElementById('aktifKullaniciRozet');
        const btn = document.getElementById('girisCikisBtn');

        if (!user) {
            if (rozet) rozet.textContent = 'Misafir / Oturum Açılmadı';
            if (btn) {
                btn.textContent = 'Giriş Yap';
                btn.href = 'login.html';
                btn.onclick = null;
            }
            return;
        }

        const rolAdi = rolEtiketleri[user.rol] || user.rol;
        if (rozet) {
            rozet.textContent = `${user.ad_soyad || user.kullanici_adi} (${rolAdi})`;
        }
        if (btn) {
            btn.textContent = 'Çıkış Yap';
            btn.href = '#';
            btn.onclick = (e) => {
                e.preventDefault();
                cikisYap();
            };
        }
    }

    function hastaKisitlamalariniUygula(user) {
        if (!user || user.rol !== 'hasta') return;

        document.querySelectorAll('[data-hasta-gizle="true"], #yeniHastaForm, #hastaKayitForm').forEach(el => {
            el.classList.add('d-none');
        });
    }

    function ortadaUyariKartiniGoster(baslik, mesaj, aksiyonMetni, aksiyonHref) {
        const anaAlan = document.querySelector('main') || document.body;

        const stilId = 'vc-auth-notice-style';
        if (!document.getElementById(stilId)) {
            const style = document.createElement('style');
            style.id = stilId;
            style.textContent = `
                .vc-notice-wrapper {
                    min-height: 62vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 24px 12px;
                }
                .vc-notice-card {
                    max-width: 520px;
                    width: 100%;
                    background: #ffffff;
                    border: 1px solid #dce5ef;
                    border-radius: 20px;
                    padding: 32px 28px;
                    text-align: center;
                    box-shadow: 0 18px 40px rgba(15, 23, 42, 0.06);
                }
                .vc-notice-icon {
                    width: 56px;
                    height: 56px;
                    margin: 0 auto 16px;
                    border-radius: 16px;
                    background: linear-gradient(135deg, #e6f4f1 0%, #e0f2fe 100%);
                    color: #0f766e;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 1.5rem;
                    font-weight: 700;
                }
                .vc-notice-primary-btn {
                    background: linear-gradient(135deg, #0f766e 0%, #0284c7 100%);
                    border: none;
                    color: #ffffff;
                    font-weight: 600;
                    padding: 10px 20px;
                    border-radius: 12px;
                    text-decoration: none;
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                }
                .vc-notice-primary-btn:hover {
                    color: #ffffff;
                    opacity: 0.95;
                }
            `;
            document.head.appendChild(style);
        }

        anaAlan.innerHTML = `
            <div class="vc-notice-wrapper">
                <div class="vc-notice-card">
                    <div class="vc-notice-icon">VC</div>
                    <h2 class="h5 fw-bold mb-2" style="color: #0f172a;">${baslik}</h2>
                    <p class="text-muted small mb-4" style="line-height: 1.6;">${mesaj}</p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a href="${aksiyonHref}" class="vc-notice-primary-btn">${aksiyonMetni}</a>
                        <a href="index.html" class="btn btn-outline-secondary rounded-3 px-3 py-2 small fw-semibold">Ana Sayfaya Dön</a>
                    </div>
                </div>
            </div>
        `;
    }

    window.VitaCoreAuth = {
        kullaniciGetir,
        cikisYap,
        sayfaKoru: function (izinliRoller) {
            const user = kullaniciGetir();
            arayuzKullaniciBilgisiGuncelle(user);

            if (!Array.isArray(izinliRoller) || izinliRoller.length === 0) {
                hastaKisitlamalariniUygula(user);
                return user;
            }

            if (!user) {
                ortadaUyariKartiniGoster(
                    'Bu Ekrana Erişmek İçin Giriş Yapın',
                    'Lütfen giriş yapınız; bu ekrana bakmak ve işlem yapabilmek için yetkili bir oturum açmanız gerekmektedir.',
                    '👤 Giriş Ekranına Git',
                    'login.html'
                );
                return null;
            }

            if (!izinliRoller.includes(user.rol)) {
                const rolAdi = rolEtiketleri[user.rol] || user.rol;
                const hedefSayfa = rolHedefSayfalari[user.rol] || 'index.html';
                ortadaUyariKartiniGoster(
                    'Yetki Kapsamı Dışında Ekran',
                    `Şu an <strong>${rolAdi}</strong> rolüyle oturumunuz açık. Güvenlik ve yetki kuralları gereği bu alana erişim izniniz bulunmuyor.`,
                    'Kendi Ekranıma Geç',
                    hedefSayfa
                );
                return null;
            }

            hastaKisitlamalariniUygula(user);
            return user;
        }
    };
})();