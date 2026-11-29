// Share hasil final satu divisi ke Instagram: gambar story 1080×1920 digambar di <canvas>
// (tanpa library), lalu dibagikan lewat Web Share API (HP) atau diunduh + caption disalin (desktop).
//
// Data dari server (lihat bracket-page.blade.php):
//   { event, date, logo, division, tags: ['milf.blading', ...], url, rows: [{rank, name, city, total, photo}] }

const W = 1080;
const H = 1920;
const LIME = '#c6ff3a';
const INK = '#f4f1e8';
const BG = '#0c0c0e';
const MEDAL = { 1: LIME, 2: '#d9d9de', 3: '#e0a35c' };
const DISPLAY = '"Bebas Neue", "Arial Black", Impact, sans-serif';
const MONO = 'ui-monospace, "SF Mono", Menlo, Consolas, monospace';
const SANS = 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif';

const MAX_ROWS = 10;

function fitText(ctx, text, maxWidth) {
    if (ctx.measureText(text).width <= maxWidth) return text;
    let t = text;
    while (t.length > 1 && ctx.measureText(t + '…').width > maxWidth) t = t.slice(0, -1);
    return t.trimEnd() + '…';
}

function initials(name) {
    return name.split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase();
}

// Foto rider berasal dari origin yang sama (/storage/...), jadi canvas tidak "tainted".
// Gagal dimuat = pakai inisial saja.
function loadImage(src) {
    return new Promise((resolve) => {
        if (!src) return resolve(null);
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = src;
    });
}

function drawAvatar(ctx, img, name, cx, cy, r, ring) {
    ctx.save();
    ctx.beginPath();
    ctx.arc(cx, cy, r, 0, Math.PI * 2);
    ctx.closePath();
    ctx.fillStyle = '#1e1e22';
    ctx.fill();
    ctx.clip();
    if (img) {
        const s = Math.max((r * 2) / img.width, (r * 2) / img.height);
        const w = img.width * s;
        const h = img.height * s;
        ctx.drawImage(img, cx - w / 2, cy - r, w, h);   // rata atas: wajah biasanya di atas
    } else {
        ctx.fillStyle = 'rgba(244,241,232,.55)';
        ctx.font = `${Math.round(r * 0.9)}px ${DISPLAY}`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(initials(name), cx, cy + 3);
    }
    ctx.restore();
    ctx.beginPath();
    ctx.arc(cx, cy, r, 0, Math.PI * 2);
    ctx.lineWidth = 6;
    ctx.strokeStyle = ring;
    ctx.stroke();
}

async function renderCard(d) {
    if (document.fonts?.load) {
        try { await document.fonts.load(`80px ${DISPLAY}`); } catch (e) { /* pakai fallback */ }
    }

    const rows = d.rows.slice(0, MAX_ROWS);
    const logo = await loadImage(d.logo);
    const photos = await Promise.all(rows.map((r) => (r.rank && r.rank <= 3 ? loadImage(r.photo) : null)));

    const canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = H;
    const ctx = canvas.getContext('2d');

    // Latar
    ctx.fillStyle = BG;
    ctx.fillRect(0, 0, W, H);
    const glow = ctx.createRadialGradient(W * 0.8, 120, 40, W * 0.8, 120, 900);
    glow.addColorStop(0, 'rgba(198,255,58,.22)');
    glow.addColorStop(1, 'rgba(198,255,58,0)');
    ctx.fillStyle = glow;
    ctx.fillRect(0, 0, W, H);
    ctx.fillStyle = LIME;
    ctx.fillRect(0, 0, W, 18);

    const PAD = 72;
    ctx.textBaseline = 'alphabetic';

    // Logo event (kanan atas, proporsional)
    const LOGO_H = 170;
    const LOGO_MAX_W = 260;
    let logoW = 0;
    if (logo) {
        const sc = Math.min(LOGO_H / logo.height, LOGO_MAX_W / logo.width);
        logoW = logo.width * sc;
        ctx.drawImage(logo, W - PAD - logoW, 56, logoW, logo.height * sc);
    }

    // Header
    ctx.textAlign = 'left';
    ctx.fillStyle = LIME;
    ctx.font = `700 30px ${MONO}`;
    ctx.fillText('HASIL FINAL', PAD, 118);

    ctx.fillStyle = INK;
    ctx.font = `104px ${DISPLAY}`;
    let y = 232;
    const titleWords = d.event.toUpperCase().split(' ');
    let line = '';
    const titleLines = [];
    for (const w of titleWords) {
        const test = line ? `${line} ${w}` : w;
        if (ctx.measureText(test).width > W - PAD * 2 - (logoW ? logoW + 28 : 0) && line) { titleLines.push(line); line = w; } else { line = test; }
    }
    if (line) titleLines.push(line);
    for (const l of titleLines.slice(0, 2)) { ctx.fillText(l, PAD, y); y += 108; }

    ctx.fillStyle = 'rgba(244,241,232,.6)';
    ctx.font = `600 30px ${MONO}`;
    ctx.fillText(d.date || '', PAD, y - 8);

    // Nama divisi (pill lime)
    ctx.font = `64px ${DISPLAY}`;
    const divText = fitText(ctx, d.division.toUpperCase(), W - PAD * 2 - 56);
    const divW = ctx.measureText(divText).width + 56;
    const pillY = y + 22;
    ctx.fillStyle = LIME;
    ctx.fillRect(PAD, pillY, divW, 92);
    ctx.fillStyle = '#0a0a0b';
    ctx.textBaseline = 'middle';
    ctx.fillText(divText, PAD + 28, pillY + 49);
    ctx.textBaseline = 'alphabetic';

    // Daftar peringkat
    let ry = pillY + 92 + 56;
    // Tinggi baris menyesuaikan sisa ruang di atas footer (judul event 2 baris = ruang lebih sempit).
    const footerTop = H - 120;
    const natural = rows.reduce((sum, r) => sum + (r.rank && r.rank <= 3 ? 172 : 92), 0);
    const k = Math.min(1, (footerTop - 24 - ry) / natural);
    rows.forEach((r, i) => {
        const top = r.rank && r.rank <= 3;
        const h = Math.round((top ? 172 : 92) * k);
        const accent = top ? MEDAL[r.rank] : 'rgba(244,241,232,.22)';

        ctx.fillStyle = top ? 'rgba(255,255,255,.06)' : 'rgba(255,255,255,.025)';
        ctx.fillRect(PAD, ry, W - PAD * 2, h - 12);
        ctx.fillStyle = accent;
        ctx.fillRect(PAD, ry, top ? 10 : 6, h - 12);

        const midY = ry + (h - 12) / 2;
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = top ? accent : INK;
        ctx.font = `${Math.round((top ? 96 : 52) * k)}px ${DISPLAY}`;
        ctx.fillText(r.rank ? String(r.rank).padStart(2, '0') : '—', PAD + 34, midY + 4);

        let textX = PAD + (top ? 170 : 130);
        if (top) {
            drawAvatar(ctx, photos[i], r.name, PAD + 232, midY, Math.round(62 * k), accent);
            textX = PAD + 322;
        }

        const totalW = 170;
        ctx.fillStyle = INK;
        ctx.font = `700 ${Math.round((top ? 46 : 34) * k)}px ${SANS}`;
        const name = fitText(ctx, r.name, W - PAD - totalW - textX - 16);
        ctx.fillText(name, textX, midY - (top ? Math.round(16 * k) : 0));
        if (top) {
            ctx.fillStyle = 'rgba(244,241,232,.55)';
            ctx.font = `600 ${Math.round(26 * k)}px ${MONO}`;
            ctx.fillText(fitText(ctx, (r.city || '').toUpperCase(), W - PAD - totalW - textX - 16), textX, midY + Math.round(32 * k));
        }

        ctx.textAlign = 'right';
        ctx.fillStyle = r.rank === 1 ? LIME : INK;
        ctx.font = `${Math.round((top ? 84 : 52) * k)}px ${DISPLAY}`;
        ctx.fillText(Number(r.total).toFixed(1), W - PAD - 28, midY + 4);

        ry += h;
    });

    // Footer: watermark saja (pengingat tag ada di halaman & caption, bukan di gambar).
    ctx.fillStyle = 'rgba(244,241,232,.2)';
    ctx.fillRect(PAD, footerTop, W - PAD * 2, 3);
    ctx.textAlign = 'center';
    ctx.textBaseline = 'alphabetic';
    ctx.fillStyle = 'rgba(244,241,232,.4)';
    ctx.font = `600 24px ${MONO}`;
    ctx.fillText('FRAMEBLADESCORE', W / 2, footerTop + 64);

    return new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
}

function buildCaption(d) {
    const top = d.rows.filter((r) => r.rank && r.rank <= 3);
    const medals = { 1: '🥇', 2: '🥈', 3: '🥉' };
    const lines = [
        `🏆 Hasil Final ${d.division} — ${d.event}`,
        '',
        ...top.map((r) => `${medals[r.rank]} ${r.name}`),
        '',
        `Selamat untuk semua rider! Jangan lupa tag ${d.tags.map((t) => '@' + t).join(' dan ')} 🙌`,
    ];
    if (d.url) lines.push('', d.url);
    return lines.join('\n');
}

document.addEventListener('alpine:init', () => {
    Alpine.data('igShare', (data) => ({
        busy: false,
        message: '',
        tagLine: data.tags.map((t) => '@' + t).join(' dan '),

        async share() {
            if (this.busy) return;
            this.busy = true;
            this.message = '';
            const caption = buildCaption(data);
            try {
                const blob = await renderCard(data);
                if (!blob) throw new Error('gagal membuat gambar');
                const slug = data.division.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                const file = new File([blob], `hasil-${slug}.png`, { type: 'image/png' });

                if (navigator.canShare?.({ files: [file] })) {
                    try {
                        await navigator.share({ files: [file], text: caption });
                        this.message = `Pilih Instagram, lalu jangan lupa tag ${this.tagLine}.`;
                    } catch (e) {
                        if (e.name !== 'AbortError') throw e;   // user menutup dialog share = bukan error
                    }
                } else {
                    // Desktop / browser tanpa share file: unduh gambar + salin caption.
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = file.name;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    setTimeout(() => URL.revokeObjectURL(a.href), 10000);
                    let copied = false;
                    try { await navigator.clipboard.writeText(caption); copied = true; } catch (e) { /* clipboard diblokir */ }
                    this.message = `Gambar terunduh${copied ? ' dan caption disalin' : ''}. Upload ke Instagram, jangan lupa tag ${this.tagLine}.`;
                }
            } catch (e) {
                console.error(e);
                this.message = 'Gagal membuat gambar. Coba lagi.';
            } finally {
                this.busy = false;
            }
        },
    }));
});
