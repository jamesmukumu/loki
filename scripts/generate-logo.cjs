// Generate an outlined logo from the original Figtree Medium font.
// Usage: node scripts/generate-logo.cjs <opentype.cjs> <Figtree-Medium.ttf>
const fs = require('node:fs');
const path = require('node:path');
const opentype = require(process.argv[2]);
const font = opentype.loadSync(process.argv[3]);
const size = 120;
const baseline = 112;
let x = 24;
const letters = [];
let accent;
for (const char of 'loki') {
    const glyph = font.charToGlyph(char);
    const outline = glyph.getPath(x, baseline, size);
    outline.fill = '#172334';
    letters.push(outline.toSVG(3));
    if (char === 'k') {
        const box = outline.getBoundingBox();
        const armX = box.x1 + (box.x2 - box.x1) * 0.29;
        const jointY = box.y1 + (box.y2 - box.y1) * 0.57;
        accent = `<defs><clipPath id="upper"><rect x="${armX}" y="${box.y1}" width="${box.x2 - armX + 1}" height="${jointY - box.y1}"/></clipPath><clipPath id="lower"><rect x="${armX}" y="${jointY}" width="${box.x2 - armX + 1}" height="${box.y2 - jointY + 1}"/></clipPath></defs><g clip-path="url(#upper)" fill="#7950ED">${outline.toSVG(3).replace(/ fill="[^"]*"/, '')}</g><g clip-path="url(#lower)" fill="#00BFA5">${outline.toSVG(3).replace(/ fill="[^"]*"/, '')}</g>`;
    }
    x += glyph.advanceWidth / font.unitsPerEm * size + 1;
}
const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${Math.ceil(x + 24)} 140" role="img" aria-labelledby="title"><title id="title">loki — Figtree wordmark</title>${letters.join('')}${accent}</svg>\n`;
const destination = path.resolve(__dirname, '../public/images/loki-figtree.svg');
fs.mkdirSync(path.dirname(destination), { recursive: true });
fs.writeFileSync(destination, svg);
console.log(`Generated ${destination} using ${font.names.fontFamily.en}, ${font.names.fontSubfamily.en}`);
