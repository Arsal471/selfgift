const WIDTH = 1080;
const HEIGHT = 1350;

function wrap(ctx, text, maxWidth) {
    const lines = [];
    let line = '';

    for (let word of text.split(/\s+/)) {
        // A single word wider than the card is cut into pieces.
        while (ctx.measureText(word).width > maxWidth) {
            let end = word.length;
            while (end > 1 && ctx.measureText(word.slice(0, end)).width > maxWidth) end--;
            if (line) lines.push(line);
            lines.push(word.slice(0, end));
            line = '';
            word = word.slice(end);
        }

        const next = line ? `${line} ${word}` : word;

        if (ctx.measureText(next).width > maxWidth) {
            lines.push(line);
            line = word;
        } else {
            line = next;
        }
    }

    return line ? [...lines, line] : lines;
}

export async function makeCard({ title, note, dates, brand }) {
    const family = "'Instrument Sans', sans-serif";
    await Promise.all([document.fonts.load(`600 84px ${family}`), document.fonts.load(`400 40px ${family}`)]);

    const canvas = document.createElement('canvas');
    canvas.width = WIDTH;
    canvas.height = HEIGHT;
    const ctx = canvas.getContext('2d');

    ctx.fillStyle = '#be123c';
    ctx.fillRect(0, 0, WIDTH, HEIGHT);
    ctx.fillStyle = 'rgb(255 255 255 / 0.22)';
    ctx.fillRect(860, 0, 80, HEIGHT);
    ctx.fillRect(0, 170, WIDTH, 80);

    ctx.fillStyle = '#ffffff';
    ctx.textBaseline = 'top';
    ctx.font = `400 44px ${family}`;
    ctx.fillText(title, 90, 330);

    let size = 96;
    let lines;
    do {
        ctx.font = `600 ${size}px ${family}`;
        lines = wrap(ctx, note, 730);
        size -= 6;
    } while (lines.length * (size + 6) * 1.2 > 660 && size > 36);

    const lineHeight = (size + 6) * 1.2;
    lines.forEach((line, i) => ctx.fillText(line, 90, 420 + i * lineHeight));

    ctx.font = `400 38px ${family}`;
    ctx.fillText(dates, 90, 1150, 730);
    ctx.font = `600 48px ${family}`;
    ctx.fillText(brand, 90, 1215);

    return new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
}

export async function shareCard(card) {
    const file = new File([await makeCard(card)], 'selfgift.png', { type: 'image/png' });

    if (navigator.canShare?.({ files: [file] })) {
        try {
            await navigator.share({ files: [file] });
            return;
        } catch (error) {
            if (error.name === 'AbortError') return;
        }
    }

    const link = document.createElement('a');
    link.href = URL.createObjectURL(file);
    link.download = file.name;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 10000);
}
