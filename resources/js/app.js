// Icônes Lucide — les lignes import restent toujours en haut du fichier
import {
    createIcons,
    // page d'accueil
    ArrowDown, ArrowRight, ArrowUpRight, BellRing, CalendarCheck, CalendarPlus,
    FlaskConical, HeartPulse, Mail, MapPin, Pause, Phone, Play, Quote, Search, Sparkles,
    Stethoscope, Syringe, Video,
    // menu des espaces admin / médecin / patient
    LayoutDashboard, Users, Layers, Pill, CalendarDays, Clock, UserRound, FolderHeart,
    Bell, ArrowLeft, LogOut, Menu,
    // connexion / inscription
    Lock, User, Eye, EyeOff, LogIn, UserPlus, ShieldCheck, Activity,
    // tableau de bord (template admin.html)
    LayoutGrid, Globe, FileText, X,
    // agenda médecin (template doctor.html)
    Hourglass, XCircle,
    // consultations (ordonnance, analyses, radios)
    Plus, Check, Printer, Scan, Trash2, Newspaper,
} from 'lucide';

// Icônes disponibles (nouvelle icône ? ajoutez son nom ci-dessus ET ici)
const icons = {
    ArrowDown, ArrowRight, ArrowUpRight, BellRing, CalendarCheck, CalendarPlus,
    FlaskConical, HeartPulse, Mail, MapPin, Pause, Phone, Play, Quote, Search, Sparkles,
    Stethoscope, Syringe, Video,
    LayoutDashboard, Users, Layers, Pill, CalendarDays, Clock, UserRound, FolderHeart,
    Bell, ArrowLeft, LogOut, Menu,
    Lock, User, Eye, EyeOff, LogIn, UserPlus, ShieldCheck, Activity,
    LayoutGrid, Globe, FileText, X,
    Hourglass, XCircle,
    Plus, Check, Printer, Scan, Trash2, Newspaper,
};

// Toutes les pages : <i data-lucide="calendar-days"></i> devient un dessin
createIcons({ icons });

// Cartes 3D : inclinaison qui suit la souris
document.querySelectorAll('[data-tilt]').forEach((card) => {
    const max = Number(card.dataset.tilt) || 10;
    card.addEventListener('pointermove', (e) => {
        if (e.pointerType !== 'mouse') return;
        const r = card.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width;
        const y = (e.clientY - r.top) / r.height;
        card.style.setProperty('--ry', `${(x - 0.5) * 2 * max}deg`);
        card.style.setProperty('--rx', `${(0.5 - y) * 2 * max}deg`);
        card.style.setProperty('--gx', `${x * 100}%`);
        card.style.setProperty('--gy', `${y * 100}%`);
        card.style.setProperty('--go', '1');
    });
    card.addEventListener('pointerleave', () => {
        card.style.setProperty('--rx', '0deg');
        card.style.setProperty('--ry', '0deg');
        card.style.setProperty('--go', '0');
    });
});
// Connexion / inscription : faire glisser le panneau sans recharger la page
document.querySelectorAll('[data-auth-switch]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const box = document.querySelector('[data-auth]');
        if (!box) return;
        const toRegister = btn.dataset.authSwitch === 'register';
        box.classList.toggle('is-register', toRegister);
        // l'adresse change aussi (/login ou /register), sans rechargement
        history.replaceState(null, '', toRegister ? box.dataset.registerUrl : box.dataset.loginUrl);
        document.title = (toRegister ? 'Créer un compte' : 'Connexion') + ' · MediGest';
        // place le curseur dans le premier champ du formulaire qui apparaît
        setTimeout(() => box.querySelector(toRegister ? '#register_name' : '#login_email')?.focus({ preventScroll: true }), 650);
    });
});

// Mot de passe : l'œil affiche ou cache ce qui est tapé
document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.togglePassword);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.innerHTML = `<i data-lucide="${show ? 'eye-off' : 'eye'}" class="size-4"></i>`;
        btn.setAttribute('aria-label', show ? 'Cacher le mot de passe' : 'Afficher le mot de passe');
        createIcons({ icons });
    });
});

// Comptes de démonstration : remplir le formulaire de connexion en un clic
document.querySelectorAll('[data-fill-email]').forEach((btn) => {
    btn.addEventListener('click', () => {
        document.getElementById('login_email').value = btn.dataset.fillEmail;
        document.getElementById('login_password').value = btn.dataset.fillPassword;
    });
});

// Menu latéral sur mobile
document.querySelectorAll('[data-drawer-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => document.getElementById('drawer')?.classList.toggle('hidden'));
});

// Messages de succès : disparaissent après 4 secondes
document.querySelectorAll('[data-autohide]').forEach((el) => setTimeout(() => el.remove(), 4000));

// =====================================================================
// TEMPLATE MEDIGEST V2 : écran de chargement, compteurs, bande des jours,
// onglets, vidéos santé, recherche dans la page (espaces admin / médecin / patient)
// =====================================================================

// ---------- Écran de chargement ----------
const splash = document.querySelector('.splash');
if (splash) {
    const hideSplash = () => splash.classList.add('is-hidden');
    if (document.readyState === 'complete') setTimeout(hideSplash, 300);
    else window.addEventListener('load', () => setTimeout(hideSplash, 500));
    setTimeout(hideSplash, 2000);   // sécurité si une vidéo tarde
}

// ---------- Compteurs animés : <span data-count="1280">0</span> ----------
const animateCount = (el) => {
    const target = Number(el.dataset.count);
    const decimals = Number(el.dataset.decimals || 0);
    const suffix = el.dataset.suffix || '';
    const start = performance.now();
    const step = (now) => {
        const t = Math.min(1, (now - start) / 1400);
        const eased = 1 - Math.pow(1 - t, 4);
        el.textContent = (target * eased).toLocaleString('fr-FR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) + suffix;
        if (t < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
};
const countObserver = new IntersectionObserver((entries) => {
    entries.forEach((e) => {
        if (e.isIntersecting) {
            animateCount(e.target);
            countObserver.unobserve(e.target);
        }
    });
}, { threshold: 0.4 });
document.querySelectorAll('[data-count]').forEach((el) => countObserver.observe(el));

// ---------- Onglets (data-tabs="id" / data-tab / data-panel) ----------
document.querySelectorAll('[data-tabs]').forEach((group) => {
    group.querySelectorAll('[data-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            group.querySelectorAll('[data-tab]').forEach((t) => t.classList.toggle('is-active', t === tab));
            const scope = document.getElementById(group.dataset.tabs);
            scope?.querySelectorAll('[data-panel]').forEach((p) => {
                p.hidden = tab.dataset.tab !== 'all' && p.dataset.panel !== tab.dataset.tab;
                if (!p.hidden) p.querySelectorAll('.bar').forEach((b) => { b.style.animation = 'none'; b.offsetHeight; b.style.animation = ''; });
            });
        });
    });
});

// ---------- Bande des jours (carte calendrier) ----------
const FR_DAYS = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'];
const FR_MONTHS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
// Les éléments de [data-day-items] qui ont data-date="AAAA-MM-JJ" sont filtrés selon le jour cliqué ;
// [data-day-empty] s'affiche quand ce jour n'a rien. Sans data-date, la liste reste fixe (comme le template).
const dateKey = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
document.querySelectorAll('[data-day-strip]').forEach((strip) => {
    const count = Number(strip.dataset.dayStrip) || 7;
    const today = new Date();
    const box = document.querySelector('[data-day-items]');
    const dated = box ? [...box.querySelectorAll('[data-date]')] : [];
    const empty = document.querySelector('[data-day-empty]');
    const showDay = (key) => {
        if (!dated.length && !empty) return;
        let shown = 0;
        dated.forEach((item) => { item.hidden = item.dataset.date !== key; if (!item.hidden && !item.hasAttribute('data-day-marker')) shown++; });
        if (empty) empty.hidden = shown > 0;
    };
    for (let i = 0; i < count; i++) {
        const d = new Date(today);
        d.setDate(today.getDate() + i - 1);
        const key = dateKey(d);
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'day' + (i === 1 ? ' is-active' : '');
        const busy = dated.some((item) => item.dataset.date === key && !item.hasAttribute('data-day-marker'));
        btn.innerHTML = `<span>${FR_DAYS[d.getDay()]}</span><strong>${d.getDate()}</strong>${busy ? '<i class="day-dot"></i>' : ''}`;
        btn.addEventListener('click', () => {
            strip.querySelectorAll('.day').forEach((x) => x.classList.toggle('is-active', x === btn));
            document.querySelectorAll('[data-day-label]').forEach((l) => { l.textContent = i === 1 ? 'Aujourd’hui' : `${FR_DAYS[d.getDay()]}. ${d.getDate()} ${FR_MONTHS[d.getMonth()]}`; });
            showDay(key);
            document.querySelectorAll('[data-day-items] > :not([hidden])').forEach((item, k) => {
                item.style.animation = 'none'; item.offsetHeight; item.style.animation = `view-in .5s ${k * 0.05}s var(--ease) both`;
            });
        });
        strip.appendChild(btn);
    }
    showDay(dateKey(today));
    document.querySelectorAll('[data-month-label]').forEach((l) => { l.textContent = `${FR_MONTHS[today.getMonth()][0].toUpperCase()}${FR_MONTHS[today.getMonth()].slice(1)} ${today.getFullYear()}`; });
});

// ---------- Lignes répétables (ordonnance, analyses, radios) ----------
// <div data-repeater> … <div data-rows>[data-row]…</div> <template>une ligne avec __i__</template> [data-add-row]
document.querySelectorAll('[data-repeater]').forEach((box) => {
    const rows = box.querySelector('[data-rows]');
    const template = box.querySelector('template');
    let next = 1000;   // index unique pour les nouvelles lignes (items[1000][...])
    box.querySelector('[data-add-row]')?.addEventListener('click', () => {
        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__i__', String(next++)));
        createIcons({ icons });
        rows.lastElementChild?.querySelector('select, input')?.focus();
    });
    rows.addEventListener('click', (e) => {
        const remove = e.target.closest('[data-remove-row]');
        if (!remove) return;
        const row = remove.closest('[data-row]');
        if (rows.querySelectorAll('[data-row]').length > 1) row.remove();
        else row.querySelectorAll('input, select').forEach((f) => { f.value = ''; });   // garder au moins une ligne vide
    });
});

// ---------- Formulaire de rendez-vous du médecin : changer de jour recharge la liste « Déjà prévu » ----------
document.querySelectorAll('[data-date-reload]').forEach((input) => {
    input.addEventListener('change', () => {
        if (!input.value) return;
        const url = new URL(window.location.href);
        url.searchParams.set('date', input.value);
        window.location.href = url.toString();
    });
});

// ---------- Vidéos santé : lecture au survol, clic = grande fenêtre ----------
document.querySelectorAll('.video-card').forEach((card) => {
    const video = card.querySelector('video');
    if (!video) return;
    card.addEventListener('mouseenter', () => { video.play().catch(() => {}); card.classList.add('is-playing'); });
    card.addEventListener('mouseleave', () => { video.pause(); card.classList.remove('is-playing'); });
});
const videoDialog = document.getElementById('video-dialog');
document.querySelectorAll('[data-open-video]').forEach((btn) => {
    btn.addEventListener('click', () => {
        if (!videoDialog) return;
        const player = videoDialog.querySelector('video');
        player.src = btn.dataset.openVideo;
        videoDialog.querySelector('[data-video-title]').textContent = btn.dataset.title || '';
        videoDialog.showModal();
        player.play().catch(() => {});
    });
});
videoDialog?.addEventListener('close', () => videoDialog.querySelector('video').pause());

// ---------- Recherche dans la page (champ de l'en-tête) : filtre les lignes des tableaux ----------
document.querySelectorAll('[data-page-search]').forEach((input) => {
    input.addEventListener('input', () => {
        const q = input.value.trim().toLowerCase();
        document.querySelectorAll('main table tbody tr, .view table tbody tr').forEach((row) => {
            row.hidden = q !== '' && !row.textContent.toLowerCase().includes(q);
        });
    });
});

// =====================================================================
// PAGE D'ACCUEIL : icônes + animations
// Ce code ne s'exécute que sur une page dont le <body> a la classe "site".
// (l'inclinaison des cartes [data-tilt] est déjà gérée plus haut)
// =====================================================================
function initAccueil() {
    // ---------- Apparition au défilement (.reveal) ----------
    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach((e) => {
            if (e.isIntersecting) {
                e.target.classList.add('is-visible');
                revealObserver.unobserve(e.target);
            }
        });
    }, { threshold: 0.12 });
    document.querySelectorAll('.reveal').forEach((el) => revealObserver.observe(el));

    // ---------- Barre de navigation : ombre quand on descend ----------
    const nav = document.querySelector('[data-nav]');
    if (nav) {
        const onScroll = () => nav.classList.toggle('shadow-xl', window.scrollY > 20);
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // ---------- Vidéo de fond : floue et sombre quand on descend ----------
    const cine = document.querySelector('[data-cine]');
    if (!cine) return;
    const video = cine.querySelector('video');
    const hero = document.querySelector('[data-cine-hero]');
    let ticking = false;
    const update = () => {
        const h = hero ? hero.offsetHeight : innerHeight;
        const p = Math.min(1, Math.max(0, scrollY / (h * 0.75)));   // 0 en haut, 1 après le héros
        document.documentElement.style.setProperty('--p', p.toFixed(3));
        ticking = false;
    };
    addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    update();

    // Pause quand l'onglet est caché (économie de batterie)
    document.addEventListener('visibilitychange', () => (document.hidden ? video.pause() : video.play().catch(() => {})));

    // ---------- Chapitres : clic = aller à ce moment de la vidéo ; la barre suit la lecture ----------
    const chapters = [...document.querySelectorAll('[data-chapter]')];
    chapters.forEach((c) => c.addEventListener('click', () => {
        video.currentTime = Number(c.dataset.start);
        video.play().catch(() => {});
    }));
    const tick = () => {
        const t = video.currentTime;
        chapters.forEach((c, i) => {
            const a = Number(c.dataset.start);
            const b = chapters[i + 1] ? Number(chapters[i + 1].dataset.start) : (video.duration || a + 10);
            const fill = c.querySelector('.chapter-fill');
            const on = t >= a && t < b;
            c.classList.toggle('is-active', on);
            c.classList.toggle('is-done', t >= b);
            if (fill) fill.style.width = on ? `${((t - a) / (b - a)) * 100}%` : '';
        });
        requestAnimationFrame(tick);
    };
    if (chapters.length) requestAnimationFrame(tick);

    // ---------- Bouton Pause / Lecture ----------
    document.querySelectorAll('[data-cine-toggle]').forEach((b) => b.addEventListener('click', () => {
        if (video.paused) video.play(); else video.pause();
        b.innerHTML = `<i data-lucide="${video.paused ? 'play' : 'pause'}" class="size-3.5"></i> <span>${video.paused ? 'Lecture' : 'Pause'}</span>`;
        createIcons({ icons });
    }));
}

if (document.body.classList.contains('site')) initAccueil();