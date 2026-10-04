function hidePreloader() {
    const preloader = document.getElementById('preloader');
    if (preloader) {
        preloader.classList.add('loader-hidden');
    }
}

document.addEventListener("DOMContentLoaded", function () {
    setTimeout(() => {
        document.body.classList.add("loaded");
    }, 100);

    const navbarPromise = fetch('navbar.html')
        .then(response => {
            if (!response.ok) throw new Error(`Navbar yuklenemedi: ${response.status}`);
            return response.text();
        })
        .then(data => {
            const navbarPlaceholder = document.getElementById('navbar-placeholder');
            if (navbarPlaceholder) {
                navbarPlaceholder.innerHTML = data;

                const girisButonu = document.querySelector(".ms-auto a[href='login.php']");
                oturumDurumunuUygula(girisButonu);

                let page = window.location.pathname.split("/").pop() || "index.html";
                const navLinks = document.querySelectorAll(".nav-link");
                navLinks.forEach(link => {
                    if (link.getAttribute("href") === page) {
                        setTimeout(() => { link.classList.add("active"); }, 100);
                    }
                });
            }
        })
        .catch(error => {
            console.error(error);
        });

    const footerPromise = fetch('footer.html')
        .then(response => {
            if (!response.ok) throw new Error(`Footer yuklenemedi: ${response.status}`);
            return response.text();
        })
        .then(data => {
            const footerPlace = document.getElementById('footer-placeholder');
            if (footerPlace) {
                footerPlace.innerHTML = data;
            }
        })
        .catch(error => {
            console.error(error);
        });

    Promise.allSettled([navbarPromise, footerPromise]).finally(() => {
        setTimeout(hidePreloader, 300);
    });

    window.addEventListener("load", hidePreloader);

    setTimeout(hidePreloader, 5000);
});

// Giris durumu sunucudaki PHP oturumundan okunur; localStorage degistirilebildigi icin kullanilmaz.
async function oturumDurumunuUygula(girisButonu) {
    // Eski surumden kalan istemci tarafi giris kayitlari temizlenir.
    localStorage.removeItem('isLoggedIn');
    localStorage.removeItem('userDisplay');

    if (!girisButonu) return;

    try {
        const yanit = await fetch('php/oturum_durumu.php', { credentials: 'same-origin', cache: 'no-store' });
        if (!yanit.ok) return;
        const durum = await yanit.json();
        if (!durum || durum.girisYapti !== true) return;

        girisButonu.parentElement.replaceChildren(kullaniciMenusuOlustur(durum.kullanici, durum.csrfToken));
    } catch (hata) {
        // Oturum servisine ulasilamazsa sayfa "Giris Yap" butonuyla calismaya devam eder.
        console.error('Oturum durumu alinamadi:', hata);
    }
}

// Kullanici adi textContent ile eklenir; innerHTML kullanilmadigi icin icerik kod olarak calismaz.
function kullaniciMenusuOlustur(kullaniciAdi, csrfToken) {
    const kapsayici = document.createElement('div');
    kapsayici.className = 'dropdown';

    const buton = document.createElement('button');
    buton.className = 'btn btn-outline-warning dropdown-toggle';
    buton.type = 'button';
    buton.setAttribute('data-bs-toggle', 'dropdown');
    buton.setAttribute('aria-expanded', 'false');
    const simge = document.createElement('i');
    simge.className = 'fa fa-user me-1';
    buton.append(simge, ' ', (kullaniciAdi || '').trim() || 'Kullanıcı');

    const liste = document.createElement('ul');
    liste.className = 'dropdown-menu dropdown-menu-dark';
    const satir = document.createElement('li');
    const cikisLinki = document.createElement('a');
    cikisLinki.className = 'dropdown-item';
    cikisLinki.href = '#';
    cikisLinki.textContent = 'Çıkış Yap';
    cikisLinki.addEventListener('click', (e) => {
        e.preventDefault();
        logout(csrfToken);
    });
    satir.appendChild(cikisLinki);
    liste.appendChild(satir);

    kapsayici.append(buton, liste);
    return kapsayici;
}

async function logout(csrfToken) {
    const veri = new FormData();
    veri.append('csrf_token', csrfToken || '');

    try {
        const yanit = await fetch('php/logout.php', { method: 'POST', body: veri, credentials: 'same-origin' });
        if (!yanit.ok) {
            alert('Çıkış yapılamadı. Lütfen sayfayı yenileyip tekrar deneyin.');
            return;
        }
    } catch (hata) {
        console.error('Cikis istegi basarisiz:', hata);
        alert('Sunucuya ulaşılamadı, çıkış yapılamadı.');
        return;
    }
    window.location.href = 'index.html';
}